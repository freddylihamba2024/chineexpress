<?php

namespace App\Modules\Orders\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\Money;
use App\Libraries\Period;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Administration\Services\ExchangeRateService;
use App\Modules\Orders\DTO\ProfitData;
use App\Modules\Orders\Enums\CostCategory;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\ProfitModel;

/**
 * Gain réel d'une commande, en USD : argent reçu du client, remboursements déduits, moins les coûts réels.
 * Chaque dépense est convertie au taux du jour où elle a été payée ; ce qui reste dû, au taux actuel.
 */
final class ProfitService
{
    /** @var array<string, string|null> */
    private array $rates = [];

    public function __construct(private readonly ProfitModel $profits, private readonly ExchangeRateService $exchange, private readonly AuditService $audit)
    {
    }

    public static function create(): self
    {
        return new self(model(ProfitModel::class), ExchangeRateService::create(), AuditService::create());
    }

    /** @return array<string, mixed> */
    public function details(int $orderId): array
    {
        return $this->compute([$this->find($orderId)])[$orderId];
    }

    /** @return array<string, mixed> Commandes terminées ou annulées sur la période */
    public function report(?string $from, ?string $to): array
    {
        $period  = Period::of($from, $to);
        $orders  = $this->profits->closedBetween(...$period->bounds());
        $profits = $this->compute($orders);
        $rows    = [];

        foreach ($orders as $order) {
            $profit = $profits[(int) $order['id']];
            $isIdle = $profit['total_costs'] !== null && Money::compare($profit['received'], '0') === 0 && Money::compare($profit['total_costs'], '0') === 0;

            // Une commande annulée sans aucun mouvement d'argent ne dit rien du gain.
            if ($order['order_status'] === OrderStatus::Completed->value || ! $isIdle) {
                $rows[] = ProfitData::row($order, $profit);
            }
        }

        // Sans taux de change, le gain est inconnu : la commande reste dans la liste, pas dans les totaux.
        $known = array_filter($rows, static fn (array $row): bool => $row['profit'] !== null);
        $total = Money::add(...array_column($known, 'profit'));

        return [
            'from'        => $period->from,
            'to'          => $period->to,
            'orders'      => count($rows),
            'incomplete'  => count(array_filter($rows, static fn (array $row): bool => ! $row['is_final'])),
            'received'    => Money::add(...array_column($known, 'received')),
            'total_costs' => Money::add(...array_column($known, 'total_costs')),
            'profit'      => $total,
            'average'     => $known === [] ? null : Money::div($total, count($known)),
            'rows'        => $rows,
        ];
    }

    /** @param array<string, mixed> $data category, amount, note. Accepté sur une commande close : certains frais arrivent après. */
    public function addCost(int $orderId, array $data, int $actorId): void
    {
        $this->find($orderId);
        $cost = ['category' => $data['category'], 'amount' => Money::of($data['amount']), 'note' => Cast::text($data['note'])];

        $this->profits->atomic(function () use ($orderId, $cost, $actorId): void {
            $this->profits->addCost(['order_id' => $orderId, 'created_by' => $actorId] + $cost);
            $this->audit->record('order.cost_recorded', 'order', $orderId, null, $cost);
        });
    }

    public function removeCost(int $orderId, int $costId): void
    {
        $this->profits->atomic(function () use ($orderId, $costId): void {
            $cost = $this->profits->findCost($costId, $orderId) ?? throw ApiException::notFound('Coût introuvable.');
            $this->profits->removeCost($costId);
            $this->audit->record('order.cost_removed', 'order', $orderId, array_intersect_key($cost, array_flip(['category', 'amount', 'note'])));
        });
    }

    /**
     * @param list<array<string, mixed>> $orders
     *
     * @return array<int, array<string, mixed>> Par commande
     */
    private function compute(array $orders): array
    {
        if ($orders === []) {
            return [];
        }

        $ids       = array_map(static fn (array $order): int => (int) $order['id'], $orders);
        $paid      = self::byOrder($this->profits->paidToSuppliers($ids));
        $owed      = self::byOrder($this->profits->owedToSuppliers($ids));
        $transport = self::byOrder($this->profits->paidToCarriers($ids));
        $costs     = self::byOrder($this->profits->costs($ids));
        $result    = [];

        foreach ($orders as $order) {
            $id       = (int) $order['id'];
            $others   = $costs[$id] ?? [];
            $received = Money::add($order['merchandise_received'], $order['shipping_received']);
            $supplier = $this->inDollars([...$paid[$id] ?? [], ...$owed[$id] ?? []]);
            $shipping = $this->inDollars($transport[$id] ?? []);
            $other    = Money::add(...array_column($others, 'amount'));
            $total    = $supplier === null || $shipping === null ? null : Money::add($supplier, $shipping, $other);
            $missing  = self::missing($order, isset($owed[$id]), array_column($others, 'category'), $total !== null);

            $result[$id] = [
                'received'      => $received,
                'supplier_cost' => $supplier,
                'shipping_cost' => $shipping,
                'other_costs'   => $other,
                'total_costs'   => $total,
                'profit'        => $total === null ? null : Money::sub($received, $total),
                'is_final'      => $missing === [] && OrderStatus::from($order['order_status'])->isFinal(),
                'missing'       => $missing,
                'costs'         => array_map(ProfitData::cost(...), $others),
            ];
        }

        return $result;
    }

    /**
     * Ce qui peut encore changer le gain.
     *
     * @param array<string, mixed> $order
     * @param list<string>         $recorded Types des coûts saisis
     *
     * @return list<string>
     */
    private static function missing(array $order, bool $owesSupplier, array $recorded, bool $isConverted): array
    {
        $hasTransport = in_array(CostCategory::Transport->value, $recorded, true) || ((int) $order['shipments'] > 0 && (int) $order['shipments_without_cost'] === 0);
        $hasOthers    = array_diff($recorded, [CostCategory::Transport->value]) !== [];

        // Une commande annulée n'attend plus ni achat, ni transport, ni paiement.
        $isOpen = $order['order_status'] !== OrderStatus::Cancelled->value;

        return array_keys(array_filter([
            'Taux de change à saisir dans « Marge et taux »'                     => ! $isConverted,
            'Marchandise et frais : le client n’a pas tout payé'                 => $isOpen && Money::compare($order['merchandise_received'], $order['total_amount']) < 0,
            'Prix du transport à fixer pour le client'                           => $isOpen && $order['shipping_amount'] === null,
            'Transport : le client n’a pas tout payé'                            => $isOpen && Money::compare($order['shipping_received'], $order['shipping_amount']) < 0,
            'Articles sans achat approuvé'                                       => $isOpen && (bool) $order['lacks_purchase'],
            'Fournisseur pas entièrement payé : reste compté au taux actuel'     => $owesSupplier,
            'Coût du transporteur à saisir'                                      => $isOpen && ! $hasTransport,
            'Autres coûts à saisir : frais de paiement, commission, livraison'   => $isOpen && ! $hasOthers,
        ]));
    }

    /**
     * @param list<array<string, mixed>> $expenses
     *
     * @return string|null Null si un taux de change manque
     */
    private function inDollars(array $expenses): ?string
    {
        $sum = '0.00';

        foreach ($expenses as ['amount' => $amount, 'currency_code' => $currency, 'spent_at' => $at]) {
            $rate = $this->rate($currency, $at);

            if ($rate === null) {
                return null;
            }

            $sum = Money::add($sum, Money::div($amount, $rate));
        }

        return $sum;
    }

    /** Taux à cette date ; à défaut le taux actuel, car un taux ne peut pas être antidaté. */
    private function rate(string $currency, ?string $at): ?string
    {
        $key = "{$currency} {$at}";

        if (! array_key_exists($key, $this->rates)) {
            $this->rates[$key] = $this->exchange->rate($currency, $at) ?? $this->exchange->rate($currency);
        }

        return $this->rates[$key];
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<int, list<array<string, mixed>>>
     */
    private static function byOrder(array $rows): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $groups[(int) $row['order_id']][] = $row;
        }

        return $groups;
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->profits->order($id) ?? throw ApiException::notFound('Commande introuvable.');
    }
}
