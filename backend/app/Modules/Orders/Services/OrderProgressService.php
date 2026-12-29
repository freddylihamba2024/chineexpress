<?php

namespace App\Modules\Orders\Services;

use App\Exceptions\ApiException;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Orders\Models\OrderModel;

/**
 * Avancement et comptes d'une commande. Paiements, achats et expéditions la font avancer d'eux-mêmes,
 * toujours vers l'avant ; l'équipe peut corriger, mettre en pause ou annuler.
 */
final class OrderProgressService
{
    public function __construct(
        private readonly OrderModel $orders,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(model(OrderModel::class), NotificationService::create(), AuditService::create());
    }

    /**
     * Verrouille la commande jusqu'à la fin de la transaction de l'appelant.
     *
     * @return array<string, mixed>
     */
    public function lock(int $id): array
    {
        return $this->orders->lock($id) ?? throw ApiException::notFound('Commande introuvable.');
    }

    /** @return array<string, mixed> Commande verrouillée, ni close ni en pause */
    public function lockActive(int $id): array
    {
        $order  = $this->lock($id);
        $status = OrderStatus::from($order['order_status']);

        if (! $status->isStep() || $status->isFinal()) {
            throw ApiException::conflict("La commande est au statut « {$status->label()} ».");
        }

        return $order;
    }

    /** Étape atteinte automatiquement. Sans effet si la commande est plus loin, en pause ou close. */
    public function advanceTo(int $id, OrderStatus $target): void
    {
        $order   = $this->lock($id);
        $current = OrderStatus::from($order['order_status']);

        if ($current->isStep() && ! $current->isFinal() && $current->isBefore($target)) {
            $this->move($order, $target, null);
        }
    }

    /** Correction manuelle vers une étape du parcours, ou pause. */
    public function changeStatus(int $id, OrderStatus $target, ?string $note, bool $canValidate): void
    {
        $this->orders->atomic(function () use ($id, $target, $note, $canValidate): void {
            $order   = $this->lock($id);
            $current = OrderStatus::from($order['order_status']);

            if ($target === OrderStatus::Cancelled) {
                throw ApiException::conflict("Utilisez l'annulation de commande.");
            }

            if ($current === $target || $current->isFinal()) {
                throw ApiException::conflict("La commande est déjà au statut « {$current->label()} ».");
            }

            if ($target !== OrderStatus::OnHold) {
                $this->assertReachable($order, $target, $canValidate);
            }

            $this->move($order, $target, $note);
        });
    }

    /** Reprend l'étape quittée lors de la mise en pause. */
    public function resume(int $id, ?string $note): void
    {
        $this->orders->atomic(function () use ($id, $note): void {
            $order = $this->lock($id);

            if ($order['order_status'] !== OrderStatus::OnHold->value) {
                throw ApiException::conflict("Cette commande n'est pas en pause.");
            }

            $this->move($order, OrderStatus::from($this->orders->statusBeforeHold($id) ?? OrderStatus::AwaitingPayment->value), $note);
            // Un paiement a pu être validé pendant la pause.
            $this->refreshPayments($id);
        });
    }

    /** Le client annule tant que rien n'est payé ni déclaré. */
    public function cancelByCustomer(int $id, int $customerId): void
    {
        OrderService::create()->assertOwned($id, $customerId);

        $this->orders->atomic(function () use ($id): void {
            $order = $this->lock($id);

            if ($order['order_status'] !== OrderStatus::AwaitingPayment->value
                || $order['payment_status'] !== PaymentStatus::Unpaid->value
                || Money::isPositive($this->orders->pendingAmount($id, 'merchandise'))
            ) {
                throw ApiException::conflict('Cette commande est déjà engagée. Écrivez-nous pour demander son annulation.');
            }

            $this->move($order, OrderStatus::Cancelled, 'Annulée par le client');
            $this->notifications->notifyTeam('orders.update', "Commande {$order['order_number']} annulée", 'Annulation par le client.', 'order', $id);
        });
    }

    /** Les remboursements éventuels se font ensuite, paiement par paiement. */
    public function cancel(int $id, string $reason): void
    {
        $this->orders->atomic(function () use ($id, $reason): void {
            $order = $this->lock($id);

            if (OrderStatus::from($order['order_status'])->isFinal()) {
                throw ApiException::conflict('Cette commande est déjà close.');
            }

            if (Money::isPositive($this->orders->pendingAmount($id, 'merchandise')) || Money::isPositive($this->orders->pendingAmount($id, 'shipping'))) {
                throw ApiException::conflict("Validez ou rejetez d'abord les paiements en attente.");
            }

            if ($this->orders->hasActivePurchase($id) || $this->orders->hasActiveShipment($id)) {
                throw ApiException::conflict("Annulez d'abord les achats et les expéditions de cette commande.");
            }

            $this->move($order, OrderStatus::Cancelled, $reason);
        });
    }

    /**
     * Ce qui reste à payer, paiements en attente de vérification déduits.
     *
     * @param array<string, mixed> $order Commande verrouillée
     */
    public function remaining(array $order, string $purpose): string
    {
        $id  = (int) $order['id'];
        $due = $purpose === 'shipping' ? $order['shipping_amount'] : $order['total_amount'];

        return Money::sub($due, Money::add($this->orders->received($id, $purpose)['paid'], $this->orders->pendingAmount($id, $purpose)));
    }

    /** @param array<string, mixed> $order Commande verrouillée */
    public function isShippingPaid(array $order): bool
    {
        return $order['shipping_amount'] !== null
            && Money::compare($this->orders->received((int) $order['id'], 'shipping')['paid'], $order['shipping_amount']) >= 0;
    }

    /**
     * Tout a été versé, même si une partie a été remboursée ensuite. Un acompte seul ne suffit pas pour expédier.
     *
     * @param array<string, mixed> $order Commande verrouillée
     */
    public function assertBalancePaid(array $order): void
    {
        if ($order['payment_status'] !== PaymentStatus::Paid->value
            && Money::compare($this->orders->received((int) $order['id'], 'merchandise')['kept'], $order['total_amount']) < 0
        ) {
            throw ApiException::conflict("Le solde de la marchandise et des frais doit être payé avant l'expédition.");
        }
    }

    /** Recalcule les comptes après un paiement ou un remboursement ; la totalité, ou l'acompte accepté, confirme la commande. */
    public function refreshPayments(int $id): void
    {
        $order    = $this->lock($id);
        $received = $this->orders->received($id, 'merchandise');
        $status   = PaymentStatus::of($order['total_amount'], $received['paid'], $received['has_refund']);

        $this->orders->change($id, ['amount_paid' => $received['paid'], 'payment_status' => $status->value]);

        $order = ['amount_paid' => $received['paid'], 'payment_status' => $status->value] + $order;

        if ($status === PaymentStatus::Paid || DepositService::create()->isReached($order)) {
            $this->advanceTo($id, OrderStatus::Confirmed);
        }
    }

    /** @param array<string, mixed> $order */
    private function assertReachable(array $order, OrderStatus $target, bool $canValidate): void
    {
        if ($order['order_status'] === OrderStatus::OnHold->value) {
            throw ApiException::conflict("Reprenez d'abord la commande.");
        }

        if ($target === OrderStatus::AwaitingPayment) {
            throw ApiException::conflict('Une commande ne revient pas en attente de paiement.');
        }

        // Jamais de confirmation sans paiement vérifié.
        if ($order['confirmed_at'] === null) {
            throw ApiException::conflict("Le paiement demandé pour la marchandise et les frais n'est pas encore reçu.");
        }

        if (! $target->isBefore(OrderStatus::Shipping)) {
            $this->assertBalancePaid($order);
        }

        if ($target === OrderStatus::Completed && ! $canValidate) {
            throw ApiException::forbidden();
        }
    }

    /** @param array<string, mixed> $order */
    private function move(array $order, OrderStatus $target, ?string $note): void
    {
        $id     = (int) $order['id'];
        $change = ['order_status' => $target->value];

        if ($target === OrderStatus::Confirmed) {
            $change['confirmed_at'] = $order['confirmed_at'] ?? Dates::now();
        }

        if ($target === OrderStatus::Completed) {
            $change['completed_at'] = Dates::now();
        }

        $this->orders->change($id, $change);
        $this->orders->addHistory($id, $order['order_status'], $target->value, $note, service('authContext')->idOrNull());
        $this->audit->record('order.status_changed', 'order', $id, ['status' => $order['order_status']], ['status' => $target->value, 'note' => $note]);
        $due     = Money::sub($order['total_amount'], $order['amount_paid']);
        $balance = $target === OrderStatus::ReadyToShip && $order['payment_status'] === PaymentStatus::PartiallyPaid->value ? " Il reste {$due} {$order['currency_code']} à payer avant l'expédition." : '';
        $this->notifications->notify((int) $order['customer_id'], "Commande {$order['order_number']}", "Nouvelle étape : {$target->label()}.{$balance}", 'order', $id);
    }
}
