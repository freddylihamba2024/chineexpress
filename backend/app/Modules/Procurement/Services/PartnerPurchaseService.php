<?php

namespace App\Modules\Procurement\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\Dates;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Attachments\Enums\AttachedTo;
use App\Modules\Attachments\Enums\Visibility;
use App\Modules\Attachments\Services\AttachmentService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Services\OrderProgressService;
use App\Modules\Procurement\DTO\PurchaseData;
use App\Modules\Procurement\Enums\ProcurementStep;
use App\Modules\Procurement\Enums\PurchaseStatus;
use App\Modules\Procurement\Models\PurchaseModel;
use CodeIgniter\HTTP\Files\UploadedFile;

/** Suivi des achats en Chine. Le partenaire ne voit que les achats approuvés qui lui sont confiés. */
final class PartnerPurchaseService
{
    public function __construct(
        private readonly PurchaseModel $purchases,
        private readonly OrderProgressService $orders,
        private readonly AttachmentService $files,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(model(PurchaseModel::class), OrderProgressService::create(), AttachmentService::create(), NotificationService::create(), AuditService::create());
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function page(int $partnerId, ?string $step, ?string $search, int $page, int $perPage): array
    {
        $result         = $this->purchases->pageOfPurchases(['partner_id' => $partnerId, 'step' => $step, 'search' => $search], $page, $perPage);
        $result['rows'] = array_map(PurchaseData::partnerRow(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function details(int $id, int $partnerId): array
    {
        $row = $this->assigned($id, $partnerId);

        return PurchaseData::partnerRow($row) + [
            'merchandise_total'      => $row['merchandise_total'],
            'supplier_shipping_cost' => $row['supplier_shipping_cost'],
            'items'                  => array_map(PurchaseData::item(...), $this->purchases->items($id)),
            'history'                => $this->steps($id, $partnerId),
            'files'                  => $this->files->forPartner(AttachedTo::Purchase, $id),
        ];
    }

    /**
     * Étape suivante, ou difficulté signalée. On n'avance que vers l'avant.
     *
     * @param array<string, mixed> $data      note, expected_ready_at, supplier_order_reference
     * @param int|null             $partnerId Null : correction par l'équipe RDC
     */
    public function moveTo(int $id, ProcurementStep $next, array $data, int $actorId, ?int $partnerId): void
    {
        $row     = $partnerId === null ? $this->engaged($id) : $this->assigned($id, $partnerId);
        $orderId = (int) $row['order_id'];

        if ($next === ProcurementStep::Issue && $data['note'] === null) {
            throw ApiException::validation(['note' => 'Décrivez la difficulté.']);
        }

        $this->purchases->atomic(function () use ($id, $orderId, $next, $data, $actorId): void {
            $this->orders->lock($orderId);
            $purchase = $this->purchases->lock($id);
            $current  = ProcurementStep::from($purchase['procurement_status']);
            $reached  = $current === ProcurementStep::Issue ? ProcurementStep::from($this->purchases->stepBeforeIssue($id) ?? ProcurementStep::Pending->value) : $current;

            // Après une difficulté, on reprend à l'étape où l'on était.
            $allowed = $next === ProcurementStep::Issue || $reached->isBefore($next) || ($current === ProcurementStep::Issue && $next === $reached);

            if (! $allowed || ! PurchaseStatus::from($purchase['status'])->isEngaged()) {
                throw ApiException::conflict("L'achat est déjà à l'étape « {$current->label()} ».");
            }

            $this->purchases->change($id, [
                'procurement_status'       => $next->value,
                'expected_ready_at'        => Dates::toSql($data['expected_ready_at']) ?? $purchase['expected_ready_at'],
                'supplier_order_reference' => Cast::text($data['supplier_order_reference']) ?? $purchase['supplier_order_reference'],
            ]);
            $this->purchases->addHistory($id, $current->value, $next->value, $data['note'], $actorId);
            $this->audit->record('purchase.step_changed', 'purchase_order', $id, ['step' => $current->value], ['step' => $next->value]);
            $this->notifications->notifyTeam('purchases.update', "Achat {$purchase['purchase_order_number']} : {$next->label()}", $data['note'] ?? 'Mise à jour du suivi en Chine.', 'purchase', $id);
            $this->advanceOrder($orderId, $next);
        });
    }

    /** @return array<string, mixed> */
    public function attach(int $id, UploadedFile $file, int $partnerId): array
    {
        $this->assigned($id, $partnerId);

        return $this->files->attach($file, AttachedTo::Purchase, $id, Visibility::Partner, $partnerId);
    }

    private function advanceOrder(int $orderId, ProcurementStep $step): void
    {
        if ($step === ProcurementStep::Issue) {
            return;
        }

        if (! $step->isBefore(ProcurementStep::InPreparation)) {
            $this->orders->advanceTo($orderId, OrderStatus::InProduction);
        }

        if (! $step->isBefore(ProcurementStep::GoodsReady) && $this->purchases->isOrderReady($orderId)) {
            $this->orders->advanceTo($orderId, OrderStatus::ReadyToShip);
        }
    }

    /**
     * Étapes en Chine seulement. Les notes de l'équipe RDC restent internes.
     *
     * @return list<array<string, mixed>>
     */
    private function steps(int $id, int $partnerId): array
    {
        $steps = array_filter($this->purchases->history($id), static fn (array $row): bool => ProcurementStep::tryFrom($row['new_status']) !== null);

        return array_values(array_map(static fn (array $row): array => PurchaseData::step(
            Cast::int($row['changed_by']) === $partnerId ? $row : ['note' => null] + $row,
        ), $steps));
    }

    /** @return array<string, mixed> */
    private function assigned(int $id, int $partnerId): array
    {
        $row = $this->purchases->findPurchase($id);

        return $row !== null && Cast::int($row['assigned_to']) === $partnerId && PurchaseStatus::from($row['status'])->isEngaged()
            ? $row
            : throw ApiException::notFound('Achat introuvable.');
    }

    /** @return array<string, mixed> */
    private function engaged(int $id): array
    {
        $row = $this->purchases->findPurchase($id) ?? throw ApiException::notFound('Achat introuvable.');

        return PurchaseStatus::from($row['status'])->isEngaged() ? $row : throw ApiException::conflict("L'achat doit d'abord être approuvé.");
    }
}
