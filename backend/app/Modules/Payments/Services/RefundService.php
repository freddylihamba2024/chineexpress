<?php

namespace App\Modules\Payments\Services;

use App\Exceptions\ApiException;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Services\OrderProgressService;
use App\Modules\Payments\DTO\PaymentData;
use App\Modules\Payments\Enums\PaymentState;
use App\Modules\Payments\Enums\RefundStatus;
use App\Modules\Payments\Models\PaymentModel;
use App\Modules\Payments\Models\RefundModel;

/** Remboursements : demandés, approuvés, puis marqués versés avec la référence du versement. */
final class RefundService
{
    public function __construct(
        private readonly RefundModel $refunds,
        private readonly PaymentModel $payments,
        private readonly OrderProgressService $orders,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(model(RefundModel::class), model(PaymentModel::class), OrderProgressService::create(), NotificationService::create(), AuditService::create());
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function page(?string $status, int $page, int $perPage): array
    {
        $result         = $this->refunds->pageOfRefunds($status, $page, $perPage);
        $result['rows'] = array_map(PaymentData::refund(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function details(int $id): array
    {
        return PaymentData::refund($this->find($id));
    }

    public function request(int $paymentId, string $amount, string $reason, int $actorId): int
    {
        return $this->refunds->atomic(function () use ($paymentId, $amount, $reason, $actorId): int {
            $payment = $this->payments->lock($paymentId) ?? throw ApiException::notFound('Paiement introuvable.');

            if ($payment['status'] !== PaymentState::Successful->value) {
                throw ApiException::conflict('Seul un paiement confirmé peut être remboursé.');
            }

            $available = Money::sub($payment['amount'], $this->refunds->engaged($paymentId));

            if (Money::compare($amount, $available) > 0) {
                throw ApiException::validation(['amount' => "Montant remboursable : {$available} {$payment['currency_code']}."]);
            }

            $id = $this->refunds->request([
                'payment_id'    => $paymentId,
                'amount'        => Money::of($amount),
                'currency_code' => $payment['currency_code'],
                'reason'        => $reason,
                'requested_by'  => $actorId,
            ]);
            $this->audit->record('refund.requested', 'refund', $id, null, ['payment_id' => $paymentId, 'amount' => $amount, 'reason' => $reason]);
            $this->notifications->notifyTeam('payments.validate', 'Remboursement à approuver', "{$amount} {$payment['currency_code']} sur {$payment['payment_number']}", 'payment', $paymentId);

            return $id;
        });
    }

    public function changeStatus(int $id, RefundStatus $next, ?string $reference, int $actorId): void
    {
        $refund = $this->find($id);

        if ($next === RefundStatus::Completed && $reference === null) {
            throw ApiException::validation(['external_reference' => 'Indiquez la référence du versement au client.']);
        }

        // Deux personnes pour l'argent. Le demandeur peut encore refuser sa propre demande.
        if ($next === RefundStatus::Approved && (int) $refund['requested_by'] === $actorId) {
            throw ApiException::forbidden('Vous avez demandé ce remboursement : une autre personne doit l’approuver.');
        }

        $this->refunds->atomic(function () use ($id, $next, $reference, $actorId, $refund): void {
            $this->orders->lock((int) $refund['order_id']);
            $payment = $this->payments->lock((int) $refund['payment_id']);
            $current = RefundStatus::from($this->find($id)['status']);

            if (! $current->canBecome($next)) {
                throw ApiException::conflict('Ce remboursement ne peut pas passer à ce statut.');
            }

            $this->refunds->change($id, [
                'status'             => $next->value,
                'processed_by'       => $actorId,
                'processed_at'       => Dates::now(),
                'external_reference' => $reference ?? $refund['external_reference'],
            ]);
            $this->audit->record('refund.status_changed', 'refund', $id, ['status' => $current->value], ['status' => $next->value]);

            if ($next === RefundStatus::Completed) {
                $this->settle($refund, $payment, $reference);
            }
        });
    }

    /**
     * @param array<string, mixed> $refund
     * @param array<string, mixed> $payment
     */
    private function settle(array $refund, array $payment, string $reference): void
    {
        $paymentId = (int) $payment['id'];
        $this->payments->addTransaction($paymentId, 'refund', $refund['amount'], $refund['currency_code'], $reference);

        if (Money::compare($this->refunds->completed($paymentId), $payment['amount']) >= 0) {
            $this->payments->change($paymentId, ['status' => PaymentState::Refunded->value]);
        }

        $this->orders->refreshPayments((int) $refund['order_id']);
        $this->notifications->notify((int) $refund['customer_id'], 'Remboursement effectué', "{$refund['amount']} {$refund['currency_code']} pour la commande {$refund['order_number']}.", 'payment', $paymentId);
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->refunds->findRefund($id) ?? throw ApiException::notFound('Remboursement introuvable.');
    }
}
