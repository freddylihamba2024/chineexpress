<?php

namespace App\Modules\Procurement\Services;

use App\Exceptions\ApiException;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Attachments\Enums\AttachedTo;
use App\Modules\Attachments\Enums\Visibility;
use App\Modules\Attachments\Services\AttachmentService;
use App\Modules\Procurement\Enums\DisbursementStatus;
use App\Modules\Procurement\Enums\PurchaseStatus;
use App\Modules\Procurement\Models\PurchaseModel;
use CodeIgniter\HTTP\Files\UploadedFile;

/** Argent versé aux fournisseurs, distinct des paiements reçus des clients. */
final class DisbursementService
{
    public function __construct(
        private readonly PurchaseModel $purchases,
        private readonly AttachmentService $files,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(model(PurchaseModel::class), AttachmentService::create(), AuditService::create());
    }

    /** @param array<string, mixed> $data */
    public function record(int $purchaseId, array $data, int $actorId): void
    {
        $this->purchases->atomic(function () use ($purchaseId, $data, $actorId): void {
            $purchase = $this->purchases->lock($purchaseId) ?? throw ApiException::notFound('Achat introuvable.');

            if (! PurchaseStatus::from($purchase['status'])->isEngaged()) {
                throw ApiException::conflict("L'achat doit être approuvé avant tout décaissement.");
            }

            $left = Money::sub($purchase['total_amount'], $this->purchases->disbursed($purchaseId, ['pending', 'processing', 'successful']));

            if (Money::compare($data['amount'], $left) > 0) {
                throw ApiException::validation(['amount' => "Il reste {$left} {$purchase['currency_code']} à verser pour cet achat."]);
            }

            $id = $this->purchases->addDisbursement([
                'purchase_order_id'     => $purchaseId,
                'amount'                => Money::of($data['amount']),
                'currency_code'         => $purchase['currency_code'],
                'payment_method'        => $data['payment_method'],
                'recipient_reference'   => $data['recipient_reference'],
                'transaction_reference' => $data['transaction_reference'],
                'recorded_by'           => $actorId,
            ]);
            $this->audit->record('disbursement.recorded', 'supplier_disbursement', $id, null, ['purchase_id' => $purchaseId, 'amount' => $data['amount'], 'currency' => $purchase['currency_code']]);
        });
    }

    /** @return int Achat concerné */
    public function changeStatus(int $id, DisbursementStatus $next, ?string $reference, int $actorId): int
    {
        $purchaseId = (int) $this->find($id)['purchase_order_id'];

        $this->purchases->atomic(function () use ($id, $purchaseId, $next, $reference, $actorId): void {
            $purchase     = $this->purchases->lock($purchaseId);
            $disbursement = $this->find($id);
            $current      = DisbursementStatus::from($disbursement['status']);
            $reference  ??= $disbursement['transaction_reference'];

            if (! $current->canBecome($next)) {
                throw ApiException::conflict('Ce décaissement ne peut pas passer à ce statut.');
            }

            if ($next === DisbursementStatus::Successful && $reference === null) {
                throw ApiException::validation(['transaction_reference' => 'Indiquez la référence du versement.']);
            }

            $this->purchases->changeDisbursement($id, [
                'status'                => $next->value,
                'transaction_reference' => $reference,
                'paid_at'               => $next === DisbursementStatus::Successful ? Dates::now() : $disbursement['paid_at'],
            ]);
            $this->audit->record('disbursement.status_changed', 'supplier_disbursement', $id, ['status' => $current->value], ['status' => $next->value]);
            $this->refreshPurchase($purchase, $actorId);
        });

        return $purchaseId;
    }

    /** @return array<string, mixed> */
    public function attach(int $id, UploadedFile $file, int $actorId): array
    {
        $this->find($id);

        return $this->files->attach($file, AttachedTo::Disbursement, $id, Visibility::Internal, $actorId);
    }

    /**
     * Le règlement ne fait pas reculer un achat déjà en cours ou reçu.
     *
     * @param array<string, mixed> $purchase
     */
    private function refreshPurchase(array $purchase, int $actorId): void
    {
        $id      = (int) $purchase['id'];
        $current = PurchaseStatus::from($purchase['status']);

        if (! in_array($current, [PurchaseStatus::Approved, PurchaseStatus::Sent, PurchaseStatus::PartiallyPaid, PurchaseStatus::Paid], true)) {
            return;
        }

        $paid = $this->purchases->disbursed($id, ['successful']);
        $next = match (true) {
            Money::compare($paid, $purchase['total_amount']) >= 0                         => PurchaseStatus::Paid,
            Money::isPositive($paid)                                                      => PurchaseStatus::PartiallyPaid,
            in_array($current, [PurchaseStatus::PartiallyPaid, PurchaseStatus::Paid], true) => PurchaseStatus::Sent,
            default                                                                       => $current,
        };

        if ($next !== $current) {
            $this->purchases->change($id, ['status' => $next->value]);
            $this->purchases->addHistory($id, $current->value, $next->value, null, $actorId);
        }
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->purchases->findDisbursement($id) ?? throw ApiException::notFound('Décaissement introuvable.');
    }
}
