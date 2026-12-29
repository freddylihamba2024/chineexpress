<?php

namespace App\Modules\Procurement\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\CurrentUser;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Attachments\Enums\AttachedTo;
use App\Modules\Attachments\Enums\Visibility;
use App\Modules\Attachments\Services\AttachmentService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Services\DepositService;
use App\Modules\Orders\Services\OrderProgressService;
use App\Modules\Procurement\DTO\PurchaseData;
use App\Modules\Procurement\Enums\ProcurementStep;
use App\Modules\Procurement\Enums\PurchaseStatus;
use App\Modules\Procurement\Models\PurchaseModel;
use App\Modules\Suppliers\Services\SupplierService;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\HTTP\Files\UploadedFile;

/** Achats auprès des fournisseurs, gérés par la RDC. Rien n'est approuvé avant le paiement complet du client, ou l'acompte accepté. */
final class PurchaseService
{
    private const MAX_TOTAL = '999999999999.99';

    public function __construct(
        private readonly PurchaseModel $purchases,
        private readonly OrderProgressService $orders,
        private readonly SupplierService $suppliers,
        private readonly AttachmentService $files,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(
            model(PurchaseModel::class),
            OrderProgressService::create(),
            SupplierService::create(),
            AttachmentService::create(),
            NotificationService::create(),
            AuditService::create(),
        );
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function page(array $filters, int $page, int $perPage): array
    {
        $result         = $this->purchases->pageOfPurchases($filters, $page, $perPage);
        $result['rows'] = array_map(PurchaseData::row(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function details(int $id): array
    {
        $row = $this->find($id);

        return PurchaseData::row($row) + [
            'merchandise_total'      => $row['merchandise_total'],
            'supplier_shipping_cost' => $row['supplier_shipping_cost'],
            'ordered_at'             => $row['ordered_at'],
            'received_at'            => $row['received_at'],
            'items'                  => array_map(PurchaseData::item(...), $this->purchases->items($id)),
            'history'                => array_map(PurchaseData::staffStep(...), $this->purchases->history($id)),
            'files'                  => $this->files->forStaff(AttachedTo::Purchase, $id),
            'disbursements'          => array_map(
                fn (array $disbursement): array => PurchaseData::disbursement($disbursement, $this->files->forStaff(AttachedTo::Disbursement, (int) $disbursement['id'])),
                $this->purchases->disbursements($id),
            ),
        ];
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    public function draft(int $orderId, array $data, array $items, int $actorId): int
    {
        $row = $this->row($data);

        return $this->purchases->atomic(function () use ($orderId, $row, $items, $actorId): int {
            // Le verrou sur la commande évite d'acheter deux fois la même quantité.
            $this->orders->lockActive($orderId);
            $lines = $this->lines($orderId, $row, $items, 0);
            $row   = self::totals($row, $lines);
            $id    = $this->purchases->draft(['order_id' => $orderId, 'created_by' => $actorId] + $row);
            $this->purchases->replaceItems($id, $lines);
            $this->purchases->addHistory($id, null, PurchaseStatus::Draft->value, null, $actorId);
            $this->audit->record('purchase.created', 'purchase_order', $id, null, ['order_id' => $orderId, 'supplier_id' => $row['supplier_id'], 'total' => $row['total_amount'], 'currency' => $row['currency_code']]);

            return $id;
        });
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    public function update(int $id, array $data, array $items): void
    {
        $orderId = (int) $this->find($id)['order_id'];
        $row     = $this->row($data);

        $this->purchases->atomic(function () use ($id, $orderId, $row, $items): void {
            $this->orders->lockActive($orderId);
            $before = $this->purchases->lock($id);

            if ($before['status'] !== PurchaseStatus::Draft->value) {
                throw ApiException::conflict('Seul un brouillon peut être modifié.');
            }

            $lines = $this->lines($orderId, $row, $items, $id);
            $row   = self::totals($row, $lines);
            $this->purchases->change($id, $row);
            $this->purchases->replaceItems($id, $lines);
            $this->audit->record('purchase.updated', 'purchase_order', $id, ['total' => $before['total_amount']], ['total' => $row['total_amount']]);
        });
    }

    /** Partenaire chargé du suivi en Chine. */
    public function assign(int $id, ?int $partnerId): void
    {
        $before = $this->find($id);

        if ($partnerId !== null) {
            AccountService::create()->assertCanHandle($partnerId, 'purchases.update_assigned', 'partner_id');
        }

        $this->purchases->atomic(function () use ($id, $partnerId, $before): void {
            $this->purchases->change($id, ['assigned_to' => $partnerId]);
            $this->audit->record('purchase.assigned', 'purchase_order', $id, ['partner_id' => $before['assigned_to']], ['partner_id' => $partnerId]);

            if ($partnerId !== null && $partnerId !== Cast::int($before['assigned_to']) && PurchaseStatus::from($before['status'])->isEngaged()) {
                $this->notifyPartner($partnerId, $before);
            }
        });
    }

    public function changeStatus(int $id, PurchaseStatus $next, ?string $note, CurrentUser $actor): void
    {
        $orderId = (int) $this->find($id)['order_id'];

        $this->purchases->atomic(function () use ($id, $orderId, $next, $note, $actor): void {
            if ($next === PurchaseStatus::Approved) {
                // Le réglage de l'acompte a pu changer depuis le dernier paiement.
                $this->orders->refreshPayments($orderId);
            }

            $order    = $this->orders->lock($orderId);
            $purchase = $this->purchases->lock($id);
            $current  = PurchaseStatus::from($purchase['status']);

            if (! $current->canBecome($next)) {
                throw ApiException::conflict('Cet achat ne peut pas passer à ce statut.');
            }

            if ($current->requiresValidation($next)) {
                $actor->authorize('purchases.validate');
            }

            match ($next) {
                PurchaseStatus::Approved  => $this->assertApprovable($order, $purchase),
                PurchaseStatus::Cancelled => $this->assertCancellable($id),
                default                   => null,
            };

            $this->purchases->change($id, ['status' => $next->value] + match ($next) {
                PurchaseStatus::Sent     => ['ordered_at' => Dates::now()],
                PurchaseStatus::Received => ['received_at' => Dates::now()],
                default                  => [],
            });
            $this->purchases->addHistory($id, $current->value, $next->value, $note, $actor->id);
            $this->audit->record('purchase.status_changed', 'purchase_order', $id, ['status' => $current->value], ['status' => $next->value]);
            $this->afterChange($purchase, $next);
        });
    }

    /** @return array<string, mixed> */
    public function attach(int $id, UploadedFile $file, bool $visibleToPartner, int $actorId): array
    {
        $this->find($id);

        return $this->files->attach($file, AttachedTo::Purchase, $id, $visibleToPartner ? Visibility::Partner : Visibility::Internal, $actorId);
    }

    /** @param array<string, mixed> $purchase */
    private function afterChange(array $purchase, PurchaseStatus $next): void
    {
        $orderId = (int) $purchase['order_id'];

        if ($next === PurchaseStatus::PendingApproval) {
            $this->notifications->notifyTeam('purchases.validate', 'Achat à approuver', "{$purchase['purchase_order_number']} : {$purchase['total_amount']} {$purchase['currency_code']}", 'purchase', (int) $purchase['id']);
        }

        if ($next === PurchaseStatus::Approved) {
            $this->orders->advanceTo($orderId, OrderStatus::Procurement);

            if ($purchase['assigned_to'] !== null) {
                $this->notifyPartner((int) $purchase['assigned_to'], $purchase);
            }
        }

        if ($next === PurchaseStatus::Received && $this->purchases->isOrderReady($orderId)) {
            $this->orders->advanceTo($orderId, OrderStatus::ReadyToShip);
        }
    }

    /** @param array<string, mixed> $purchase */
    private function notifyPartner(int $partnerId, array $purchase): void
    {
        $this->notifications->notify($partnerId, 'Achat à réaliser', "L'achat {$purchase['purchase_order_number']} vous est confié.", 'purchase', (int) $purchase['id']);
    }

    /**
     * @param array<string, mixed> $order
     * @param array<string, mixed> $purchase
     */
    private function assertApprovable(array $order, array $purchase): void
    {
        if (! DepositService::allowsPurchase($order)) {
            throw ApiException::conflict("Achat bloqué : le client n'a pas encore payé la totalité de la marchandise et des frais, ou l'acompte accepté.");
        }

        $status = OrderStatus::from($order['order_status']);

        if (! $status->isStep() || $status->isFinal()) {
            throw ApiException::conflict("La commande est au statut « {$status->label()} ».");
        }

        $this->suppliers->assertUsable((int) $purchase['supplier_id']);
    }

    private function assertCancellable(int $id): void
    {
        if (Money::isPositive($this->purchases->disbursed($id, ['pending', 'processing', 'successful']))) {
            throw ApiException::conflict("De l'argent est engagé auprès du fournisseur. Annulez d'abord les décaissements.");
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function row(array $data): array
    {
        $partnerId = Cast::int($data['partner_id']);
        $this->suppliers->assertUsable((int) $data['supplier_id']);

        if ($partnerId !== null) {
            AccountService::create()->assertCanHandle($partnerId, 'purchases.update_assigned', 'partner_id');
        }

        return [
            'supplier_id'              => (int) $data['supplier_id'],
            'currency_code'            => $data['currency_code'],
            'supplier_shipping_cost'   => Money::of($data['supplier_shipping_cost']),
            'supplier_order_reference' => $data['supplier_order_reference'],
            'expected_ready_at'        => Dates::toSql($data['expected_ready_at']),
            'assigned_to'              => $partnerId,
        ];
    }

    /**
     * @param array<string, mixed>       $row
     * @param list<array<string, mixed>> $items
     *
     * @return list<array<string, mixed>>
     */
    private function lines(int $orderId, array $row, array $items, int $exceptId): array
    {
        $ordered = array_column($this->purchases->orderItems($orderId, $row['supplier_id'], $exceptId), null, 'id');
        $lines   = [];

        foreach ($items as $index => $item) {
            $itemId = (int) $item['order_item_id'];
            $source = $ordered[$itemId] ?? throw ApiException::validation(["items.{$index}.order_item_id" => "Cet article n'appartient pas à la commande."]);
            $left   = (int) $source['quantity'] - (int) $source['purchased'];

            if ((int) $item['quantity'] > $left) {
                throw ApiException::validation(["items.{$index}.quantity" => "Il reste {$left} unité(s) à acheter pour cet article."]);
            }

            $ordered[$itemId]['purchased'] += (int) $item['quantity'];
            $lines[] = [
                'order_item_id'       => $itemId,
                'supplier_product_id' => $source['supplier_product_id'],
                'description'         => Cast::text($item['description']) ?? $source['product_name_snapshot'],
                'quantity'            => (int) $item['quantity'],
                'unit_cost'           => Money::of($item['unit_cost']),
                'line_total'          => Money::mul($item['unit_cost'], (int) $item['quantity']),
                'currency_code'       => $row['currency_code'],
            ];
        }

        return $lines;
    }

    /**
     * @param array<string, mixed>       $row
     * @param list<array<string, mixed>> $lines
     *
     * @return array<string, mixed>
     */
    private static function totals(array $row, array $lines): array
    {
        $merchandise = Money::add(...array_column($lines, 'line_total'));
        $total       = Money::add($merchandise, $row['supplier_shipping_cost']);

        if (Money::compare($total, self::MAX_TOTAL) > 0) {
            throw ApiException::validation(['items' => 'Le total dépasse le montant autorisé.']);
        }

        return ['merchandise_total' => $merchandise, 'total_amount' => $total] + $row;
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->purchases->findPurchase($id) ?? throw ApiException::notFound('Achat introuvable.');
    }
}
