<?php

namespace App\Modules\Payments\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Administration\Services\ExchangeRateService;
use App\Modules\Administration\Services\ReferenceService;
use App\Modules\Attachments\Enums\AttachedTo;
use App\Modules\Attachments\Enums\Visibility;
use App\Modules\Attachments\Services\AttachmentService;
use App\Modules\Notifications\Enums\EmailTemplate;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Services\OrderProgressService;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Payments\DTO\PaymentData;
use App\Modules\Payments\Enums\PaymentPurpose;
use App\Modules\Payments\Enums\PaymentState;
use App\Modules\Payments\Models\PaymentModel;
use App\Modules\Payments\Models\RefundModel;
use CodeIgniter\HTTP\Files\UploadedFile;

/** Paiements des clients. Un paiement n'est jamais confirmé sans la vérification d'une personne autorisée. */
final class PaymentService
{
    /** Seul moyen sans numéro de transaction. */
    private const CASH = 'CASH';

    public function __construct(
        private readonly PaymentModel $payments,
        private readonly RefundModel $refunds,
        private readonly OrderProgressService $orders,
        private readonly AttachmentService $files,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(
            model(PaymentModel::class),
            model(RefundModel::class),
            OrderProgressService::create(),
            AttachmentService::create(),
            NotificationService::create(),
            AuditService::create(),
        );
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageForCustomer(int $customerId, ?int $orderId, ?string $status, int $page, int $perPage): array
    {
        $result         = $this->payments->pageOfPayments(['customer_id' => $customerId, 'order_id' => $orderId, 'status' => $status], $page, $perPage);
        $result['rows'] = array_map(PaymentData::row(...), $result['rows']);

        return $result;
    }

    /**
     * @param array{status: ?string, purpose: ?string, search: ?string, order_id: ?int} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageForStaff(array $filters, int $page, int $perPage): array
    {
        $result         = $this->payments->pageOfPayments($filters, $page, $perPage);
        $result['rows'] = array_map(PaymentData::staffRow(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function detailsForCustomer(int $id, int $customerId): array
    {
        return PaymentData::row($this->owned($id, $customerId)) + ['files' => $this->files->forCustomer(AttachedTo::Payment, $id)];
    }

    /** @return array<string, mixed> */
    public function detailsForStaff(int $id): array
    {
        return PaymentData::staffRow($this->find($id)) + [
            'files'   => $this->files->forStaff(AttachedTo::Payment, $id),
            'refunds' => array_map(PaymentData::refund(...), $this->refunds->listOf($id)),
        ];
    }

    /**
     * Paiement déclaré par le client, ou saisi par l'équipe ; il reste à vérifier dans les deux cas.
     *
     * @param array<string, mixed> $data
     * @param int|null             $customerId Client connecté ; null pour l'équipe
     */
    public function declare(int $orderId, array $data, ?UploadedFile $proof, int $actorId, ?int $customerId): int
    {
        if ($customerId !== null) {
            OrderService::create()->assertOwned($orderId, $customerId);
        }

        $method    = $this->method((int) $data['payment_method_id']);
        $reference = Cast::text($data['transaction_reference']);
        $paidAt    = Dates::toSql($data['paid_at']) ?? Dates::now();

        if ($reference === null && $method['code'] !== self::CASH) {
            throw ApiException::validation(['transaction_reference' => 'Indiquez la référence de la transaction.']);
        }

        if ($paidAt > Dates::inDays(1)) {
            throw ApiException::validation(['paid_at' => 'La date du paiement est dans le futur.']);
        }

        // Une date sans heure vaut minuit : on convertit au taux en vigueur à la fin de ce jour.
        $rate = ExchangeRateService::create()->rate($data['currency_code'], min(Dates::now(), Dates::deadline(substr($paidAt, 0, 10))))
            ?? throw ApiException::validation(['currency_code' => "Aucun taux de change n'est enregistré pour cette date. Payez en USD ou contactez-nous."]);
        $value = Money::div($data['amount'], $rate);

        return $this->payments->atomic(function () use ($orderId, $data, $proof, $actorId, $customerId, $method, $reference, $paidAt, $rate, $value): int {
            $order   = $this->orders->lock($orderId);
            $purpose = PaymentPurpose::from($data['purpose'] ?? PaymentPurpose::Merchandise->value);
            $this->assertPayable($order, $purpose, $value);

            if ($reference !== null && $this->payments->referenceUsed($method['id'], $reference)) {
                throw ApiException::validation(['transaction_reference' => 'Cette référence a déjà été utilisée.']);
            }

            $id = $this->payments->declare([
                'order_id'               => $orderId,
                'customer_id'            => $order['customer_id'],
                'payment_method_id'      => $method['id'],
                'purpose'                => $purpose->value,
                'amount'                 => Money::of($data['amount']),
                'currency_code'          => $data['currency_code'],
                'exchange_rate_snapshot' => $rate,
                'order_currency_amount'  => $value,
                'transaction_reference'  => $reference,
                'paid_at'                => $paidAt,
                'status'                 => PaymentState::Pending->value,
                'recorded_by'            => $customerId === null ? $actorId : null,
            ]);

            if ($proof !== null) {
                $this->files->attach($proof, AttachedTo::Payment, $id, Visibility::Customer, $actorId);
            }

            $this->audit->record('payment.declared', 'payment', $id, null, ['order_id' => $orderId, 'amount' => $data['amount'], 'currency' => $data['currency_code'], 'purpose' => $purpose->value], $actorId);
            $this->notifications->notifyTeam('payments.validate', 'Paiement à vérifier', "Commande {$order['order_number']} : {$data['amount']} {$data['currency_code']}", 'payment', $id);

            return $id;
        });
    }

    /** @return array<string, mixed> */
    public function attachProof(int $id, UploadedFile $file, int $actorId, ?int $customerId): array
    {
        $payment = $customerId === null ? $this->find($id) : $this->owned($id, $customerId);

        if ($customerId !== null && $payment['status'] !== PaymentState::Pending->value) {
            throw ApiException::conflict('Ce paiement est déjà traité.');
        }

        return $this->files->attach($file, AttachedTo::Payment, $id, Visibility::Customer, $actorId);
    }

    public function cancelByCustomer(int $id, int $customerId): void
    {
        $payment = $this->owned($id, $customerId);

        $this->payments->atomic(function () use ($id, $payment): void {
            $this->orders->lock((int) $payment['order_id']);
            $this->lockPending($id);
            $this->payments->change($id, ['status' => PaymentState::Cancelled->value]);
            $this->audit->record('payment.cancelled', 'payment', $id);
        });
    }

    public function confirm(int $id, int $verifierId): void
    {
        $payment = $this->find($id);

        // Deux personnes pour l'argent : celle qui saisit ne confirme pas.
        if (in_array($verifierId, [Cast::int($payment['recorded_by']), (int) $payment['customer_id']], true)) {
            throw ApiException::forbidden('Vous avez saisi ce paiement : une autre personne doit le confirmer.');
        }

        $this->payments->atomic(function () use ($id, $verifierId, $payment): void {
            $orderId = (int) $payment['order_id'];
            $order   = $this->orders->lock($orderId);
            $this->lockPending($id);

            if ($order['order_status'] === OrderStatus::Cancelled->value) {
                throw ApiException::conflict('Cette commande est annulée. Rejetez le paiement ou rouvrez une commande.');
            }

            $this->payments->change($id, ['status' => PaymentState::Successful->value, 'verified_by' => $verifierId, 'verified_at' => Dates::now()]);
            $this->payments->addTransaction($id, 'confirmation', $payment['amount'], $payment['currency_code'], $payment['transaction_reference']);
            $this->audit->record('payment.confirmed', 'payment', $id, ['status' => 'pending'], ['status' => 'successful', 'amount' => $payment['amount'], 'currency' => $payment['currency_code']]);
            $this->notifications->notify((int) $payment['customer_id'], 'Paiement reçu', "Nous avons bien reçu {$payment['amount']} {$payment['currency_code']} pour la commande {$payment['order_number']}.", 'payment', $id, EmailTemplate::PaymentReceipt);
            $this->orders->refreshPayments($orderId);
        });
    }

    public function reject(int $id, int $verifierId, string $reason): void
    {
        $payment = $this->find($id);

        $this->payments->atomic(function () use ($id, $verifierId, $reason, $payment): void {
            $this->orders->lock((int) $payment['order_id']);
            $this->lockPending($id);
            $this->payments->change($id, [
                'status'           => PaymentState::Failed->value,
                'verified_by'      => $verifierId,
                'verified_at'      => Dates::now(),
                'rejection_reason' => $reason,
            ]);
            $this->audit->record('payment.rejected', 'payment', $id, ['status' => 'pending'], ['status' => 'failed', 'reason' => $reason]);
            $this->notifications->notify((int) $payment['customer_id'], 'Paiement non confirmé', "Paiement {$payment['payment_number']} : {$reason}", 'payment', $id);
        });
    }

    /** @param array<string, mixed> $order Commande verrouillée */
    private function assertPayable(array $order, PaymentPurpose $purpose, string $value): void
    {
        if (OrderStatus::from($order['order_status'])->isFinal()) {
            throw ApiException::conflict('Cette commande est close.');
        }

        if ($purpose === PaymentPurpose::Shipping && $order['shipping_amount'] === null) {
            throw ApiException::conflict("Le prix du transport n'est pas encore fixé.");
        }

        if (! Money::isPositive($value)) {
            throw ApiException::validation(['amount' => 'Ce montant est trop faible.']);
        }

        $remaining = $this->orders->remaining($order, $purpose->value);

        if (Money::compare($value, $remaining) > 0) {
            throw ApiException::validation(['amount' => Money::isPositive($remaining)
                ? "Il reste {$remaining} {$order['currency_code']} à payer, paiements en cours de vérification déduits."
                : 'Tout est déjà payé ou en cours de vérification.']);
        }
    }

    /** @return array{id: int, code: string, name: string} */
    private function method(int $id): array
    {
        return ReferenceService::create()->paymentMethod($id) ?? throw ApiException::validation(['payment_method_id' => 'Moyen de paiement indisponible.']);
    }

    private function lockPending(int $id): void
    {
        if ($this->payments->lock($id)['status'] !== PaymentState::Pending->value) {
            throw ApiException::conflict('Ce paiement est déjà traité.');
        }
    }

    /** @return array<string, mixed> */
    private function owned(int $id, int $customerId): array
    {
        $row = $this->find($id);

        return (int) $row['customer_id'] === $customerId ? $row : throw ApiException::notFound('Paiement introuvable.');
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->payments->findPayment($id) ?? throw ApiException::notFound('Paiement introuvable.');
    }
}
