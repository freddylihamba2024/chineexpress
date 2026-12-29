<?php

namespace App\Modules\Quotations\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Attachments\Enums\AttachedTo;
use App\Modules\Attachments\Enums\Visibility;
use App\Modules\Attachments\Services\AttachmentService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Quotations\DTO\InquiryData;
use App\Modules\Quotations\DTO\SupplierQuoteData;
use App\Modules\Quotations\Enums\SupplierQuoteStatus;
use App\Modules\Quotations\Models\InquiryModel;
use App\Modules\Quotations\Models\SupplierQuoteModel;
use App\Modules\Suppliers\Services\SupplierService;
use CodeIgniter\HTTP\Files\UploadedFile;

/** Recherche de fournisseurs et propositions. Le partenaire ne voit que les dossiers qui lui sont confiés, sans identité du client. */
final class SourcingService
{
    public function __construct(
        private readonly InquiryModel $inquiries,
        private readonly SupplierQuoteModel $quotes,
        private readonly SupplierService $suppliers,
        private readonly AttachmentService $files,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(
            model(InquiryModel::class),
            model(SupplierQuoteModel::class),
            SupplierService::create(),
            AttachmentService::create(),
            NotificationService::create(),
            AuditService::create(),
        );
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageForPartner(int $partnerId, ?string $status, ?string $search, int $page, int $perPage): array
    {
        $result         = $this->inquiries->pageOfInquiries(['partner_id' => $partnerId, 'status' => $status, 'search' => $search], $page, $perPage);
        $result['rows'] = array_map(InquiryData::partnerRow(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function detailsForPartner(int $id, int $partnerId): array
    {
        return InquiryData::partnerRow($this->assigned($id, $partnerId)) + [
            'items'           => array_map(InquiryData::item(...), $this->inquiries->items($id)),
            'files'           => $this->files->forPartner(AttachedTo::Inquiry, $id),
            'supplier_quotes' => array_map(
                fn (array $row): array => SupplierQuoteData::from($row, $this->files->forPartner(AttachedTo::SupplierQuote, (int) $row['id'])),
                $this->quotes->listOf($id),
            ),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function quotesOf(int $inquiryId): array
    {
        return array_map($this->present(...), $this->quotes->listOf($inquiryId));
    }

    /**
     * @param array<string, mixed> $data
     * @param int|null             $partnerId Null : saisie par l'équipe RDC
     *
     * @return array<string, mixed>
     */
    public function propose(int $inquiryId, array $data, ?int $partnerId): array
    {
        $partnerId === null ? $this->find($inquiryId) : $this->assigned($inquiryId, $partnerId);

        $itemId     = (int) $data['inquiry_item_id'];
        $supplierId = (int) $data['supplier_id'];
        $validUntil = Dates::deadline($data['valid_until']);

        if ($this->inquiries->idOfItem($itemId) !== $inquiryId) {
            throw ApiException::validation(['inquiry_item_id' => "Cet article n'appartient pas à la demande."]);
        }

        if ($validUntil !== null && $validUntil < Dates::now()) {
            throw ApiException::validation(['valid_until' => 'La date de validité est déjà passée.']);
        }

        $this->suppliers->assertUsable($supplierId);

        return $this->quotes->atomic(function () use ($inquiryId, $itemId, $supplierId, $validUntil, $data): array {
            $inquiry = InquiryService::create()->lockOpen($inquiryId);
            $id      = $this->quotes->add([
                'inquiry_item_id'     => $itemId,
                'supplier_id'         => $supplierId,
                'supplier_product_id' => $this->quotes->supplierProductId($supplierId, $itemId),
                'quoted_quantity'     => (int) $data['quantity'],
                'unit_price'          => Money::of($data['unit_price']),
                'currency_code'       => $data['currency_code'],
                'moq'                 => Cast::int($data['moq']),
                'production_days'     => Cast::int($data['production_days']),
                'valid_until'         => $validUntil,
                'supplier_reference'  => $data['supplier_reference'],
                'notes'               => $data['notes'],
            ]);
            $this->audit->record('supplier_quote.created', 'supplier_quote', $id, null, ['inquiry_id' => $inquiryId, 'supplier_id' => $supplierId, 'unit_price' => $data['unit_price'], 'currency' => $data['currency_code']]);
            $this->notifications->notifyTeam('supplier_quotes.validate', 'Nouvelle proposition fournisseur', "Dossier {$inquiry['inquiry_number']}", 'inquiry', $inquiryId);

            return $this->present($this->quotes->findQuote($id));
        });
    }

    /** @return array<string, mixed> */
    public function decide(int $id, SupplierQuoteStatus $status): array
    {
        $row = $this->quotes->findQuote($id) ?? throw ApiException::notFound('Proposition introuvable.');

        return $this->quotes->atomic(function () use ($id, $status, $row): array {
            InquiryService::create()->lockOpen((int) $row['inquiry_id']);

            if ($status === SupplierQuoteStatus::Selected) {
                $this->suppliers->assertUsable((int) $row['supplier_id']);
                $this->quotes->unselectOthers((int) $row['inquiry_item_id'], $id);
            }

            $this->quotes->changeStatus($id, $status->value);
            $this->audit->record('supplier_quote.decided', 'supplier_quote', $id, ['status' => $row['status']], ['status' => $status->value]);

            return $this->present($this->quotes->findQuote($id));
        });
    }

    /** @return array<string, mixed> */
    public function attach(int $id, UploadedFile $file, int $userId, ?int $partnerId): array
    {
        $row = $this->quotes->findQuote($id) ?? throw ApiException::notFound('Proposition introuvable.');

        if ($partnerId !== null) {
            $this->assigned((int) $row['inquiry_id'], $partnerId);
        }

        return $this->files->attach($file, AttachedTo::SupplierQuote, $id, Visibility::Partner, $userId);
    }

    /** Difficulté signalée sur un dossier : le responsable, ou à défaut l'équipe, est prévenu. */
    public function reportIssue(int $id, int $partnerId, string $message): void
    {
        $row   = $this->assigned($id, $partnerId);
        $title = "Difficulté sur le dossier {$row['inquiry_number']}";

        if ($row['assigned_to'] === null) {
            $this->notifications->notifyTeam('inquiries.update', $title, $message, 'inquiry', $id);
        } else {
            $this->notifications->notify((int) $row['assigned_to'], $title, $message, 'inquiry', $id);
        }

        $this->audit->record('inquiry.issue_reported', 'inquiry', $id, null, ['message' => $message]);
    }

    /** @return array<string, mixed> Proposition qui répond bien à cet article */
    public function quoteForItem(int $id, int $itemId, string $field): array
    {
        $row = $this->quotes->findQuote($id);

        return $row !== null && (int) $row['inquiry_item_id'] === $itemId ? $row : throw ApiException::validation([$field => 'Cette proposition concerne un autre article.']);
    }

    public function expireOverdue(): int
    {
        return $this->quotes->expireOverdue();
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function present(array $row): array
    {
        return SupplierQuoteData::from($row, $this->files->forStaff(AttachedTo::SupplierQuote, (int) $row['id']));
    }

    /** @return array<string, mixed> */
    private function assigned(int $id, int $partnerId): array
    {
        $row = $this->find($id);

        return Cast::int($row['sourcing_assigned_to']) === $partnerId ? $row : throw ApiException::notFound('Demande introuvable.');
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->inquiries->findInquiry($id) ?? throw ApiException::notFound('Demande introuvable.');
    }
}
