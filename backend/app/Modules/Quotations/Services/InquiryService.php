<?php

namespace App\Modules\Quotations\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\CurrentUser;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Attachments\Enums\AttachedTo;
use App\Modules\Attachments\Enums\Visibility;
use App\Modules\Attachments\Services\AttachmentService;
use App\Modules\Customers\Services\AddressService;
use App\Modules\Notifications\Enums\EmailTemplate;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Products\Services\CatalogService;
use App\Modules\Products\Services\VariantService;
use App\Modules\Quotations\DTO\InquiryData;
use App\Modules\Quotations\Enums\InquiryStatus;
use App\Modules\Quotations\Models\InquiryModel;
use App\Modules\Quotations\Models\QuoteModel;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\HTTP\Files\UploadedFile;

/** Demandes de prix, vues par le client et par l'équipe. */
final class InquiryService
{
    public function __construct(
        private readonly InquiryModel $inquiries,
        private readonly QuoteModel $quotes,
        private readonly AddressService $addresses,
        private readonly AttachmentService $files,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(
            model(InquiryModel::class),
            model(QuoteModel::class),
            AddressService::create(),
            AttachmentService::create(),
            NotificationService::create(),
            AuditService::create(),
        );
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageForCustomer(int $customerId, ?string $status, int $page, int $perPage): array
    {
        $result         = $this->inquiries->pageOfInquiries(['customer_id' => $customerId, 'status' => $status], $page, $perPage);
        $result['rows'] = array_map(InquiryData::row(...), $result['rows']);

        return $result;
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageForStaff(array $filters, int $page, int $perPage): array
    {
        $result         = $this->inquiries->pageOfInquiries($filters, $page, $perPage);
        $result['rows'] = array_map(InquiryData::staffRow(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function detailsForCustomer(int $id, int $customerId): array
    {
        $row = $this->owned($id, $customerId);

        return InquiryData::row($row) + $this->content($row) + ['files' => $this->files->forCustomer(AttachedTo::Inquiry, $id)];
    }

    /** @return array<string, mixed> */
    public function detailsForStaff(int $id, CurrentUser $viewer): array
    {
        $row = $this->find($id);

        return InquiryData::staffRow($row) + ['items' => array_map($this->staffItem(...), $this->inquiries->items($id))] + $this->content($row) + [
            'files'           => $this->files->forStaff(AttachedTo::Inquiry, $id),
            'supplier_quotes' => $viewer->can('supplier_quotes.view') ? SourcingService::create()->quotesOf($id) : null,
        ];
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    public function submit(int $customerId, array $data, array $items): int
    {
        $addressId = Cast::int($data['destination_address_id']);

        if ($addressId !== null) {
            $this->addresses->owned($addressId, $customerId, 'destination_address_id');
        }

        $rows = array_map($this->item(...), $items, array_keys($items));
        self::assertMinimum($rows);

        return $this->inquiries->atomic(function () use ($customerId, $data, $rows, $addressId): int {
            $id = $this->inquiries->submit([
                'customer_id'            => $customerId,
                'title'                  => Cast::text($data['title']),
                'message'                => Cast::text($data['message']),
                'preferred_currency'     => $data['preferred_currency'] ?? 'USD',
                'destination_address_id' => $addressId,
                'submitted_at'           => Dates::now(),
            ], $rows);
            $this->notifications->notifyTeam('inquiries.update', 'Nouvelle demande de prix', $rows[0]['product_name_snapshot'], 'inquiry', $id);
            $this->notifications->emailTeam('inquiries.update', EmailTemplate::InquirySubmitted, 'Nouvelle demande de devis', $rows[0]['product_name_snapshot'], 'inquiry', $id);
            $this->notifications->emailUser($customerId, EmailTemplate::InquiryReceived, 'Votre demande de devis est bien reçue', "Notre équipe l'étudie et vous enverra un devis.", 'inquiry', $id);

            return $id;
        });
    }

    /**
     * Une demande avec un article sans prix passe : son montant n'est connu qu'au devis, où le contrôle se refait.
     *
     * @param list<array<string, mixed>> $rows
     */
    private static function assertMinimum(array $rows): void
    {
        if (in_array(null, array_column($rows, 'unit_price_snapshot'), true)) {
            return;
        }

        $minimum = OrderMinimumService::create();
        $total   = Money::add(...array_map(static fn (array $row): string => Money::mul($row['unit_price_snapshot'], (int) $row['requested_quantity']), $rows));

        if ($minimum->isMissed($total)) {
            throw ApiException::conflict("Le minimum par commande est de {$minimum->amount()} USD de marchandise. Votre demande est de {$total} USD.");
        }
    }

    /** @return array<string, mixed> */
    public function attach(int $id, int $customerId, UploadedFile $file): array
    {
        $row = $this->owned($id, $customerId);

        if (! InquiryStatus::from($row['status'])->isOpen()) {
            throw ApiException::conflict("Cette demande n'accepte plus de fichier.");
        }

        return $this->files->attach($file, AttachedTo::Inquiry, $id, Visibility::Customer, $customerId);
    }

    public function cancelByCustomer(int $id, int $customerId): void
    {
        $this->owned($id, $customerId);
        $this->moveTo($id, InquiryStatus::Cancelled);
        $this->notifications->notifyTeam('inquiries.update', 'Demande annulée par le client', $this->find($id)['inquiry_number'], 'inquiry', $id);
    }

    /** Confier la demande à un partenaire lance la recherche de fournisseurs. */
    public function assign(int $id, ?int $agentId, ?int $partnerId): void
    {
        $accounts = AccountService::create();

        if ($agentId !== null) {
            $accounts->assertCanHandle($agentId, 'inquiries.update', 'assigned_to');
        }

        if ($partnerId !== null) {
            $accounts->assertCanHandle($partnerId, 'supplier_quotes.create', 'partner_id');
        }

        $this->inquiries->atomic(function () use ($id, $agentId, $partnerId): void {
            $before     = $this->lockOpen($id);
            $status     = InquiryStatus::from($before['status']);
            $newPartner = $partnerId !== null && $partnerId !== Cast::int($before['sourcing_assigned_to']);

            if ($newPartner && in_array($status, [InquiryStatus::Submitted, InquiryStatus::UnderReview], true)) {
                $status = InquiryStatus::SupplierSearch;
            }

            $this->inquiries->change($id, ['assigned_to' => $agentId, 'sourcing_assigned_to' => $partnerId, 'status' => $status->value]);
            $this->audit->record(
                'inquiry.assigned',
                'inquiry',
                $id,
                ['assigned_to' => $before['assigned_to'], 'partner_id' => $before['sourcing_assigned_to']],
                ['assigned_to' => $agentId, 'partner_id' => $partnerId],
            );

            if ($newPartner) {
                $this->notifications->notify($partnerId, 'Nouvelle demande à traiter', "Le dossier {$before['inquiry_number']} vous est confié.", 'inquiry', $id);
            }
        });
    }

    public function changeStatus(int $id, InquiryStatus $status, ?string $reason): void
    {
        if (! $status->isManual()) {
            throw ApiException::conflict('Ce statut découle du devis, il ne se fixe pas à la main.');
        }

        $row = $this->find($id);
        $this->moveTo($id, $status, $reason);

        if (! $status->isOpen()) {
            $this->notifications->notify(
                (int) $row['customer_id'],
                "Votre demande {$row['inquiry_number']} est close",
                $reason ?? "Nous ne pouvons pas y donner suite. Écrivez-nous pour en savoir plus.",
                'inquiry',
                $id,
            );
        }
    }

    /** Utilisé par les devis. L'appelant est dans une transaction et a verrouillé la demande. */
    public function follow(int $id, InquiryStatus $status): void
    {
        $this->inquiries->change($id, ['status' => $status->value, 'closed_at' => $status->isOpen() ? null : Dates::now()]);
    }

    /** @return array<string, mixed> Demande verrouillée, encore ouverte */
    public function lockOpen(int $id): array
    {
        $row = $this->inquiries->lock($id) ?? throw ApiException::notFound('Demande introuvable.');

        if (! InquiryStatus::from($row['status'])->isOpen()) {
            throw ApiException::conflict('Cette demande est déjà close.');
        }

        return $row;
    }

    private function moveTo(int $id, InquiryStatus $status, ?string $reason = null): void
    {
        $this->inquiries->atomic(function () use ($id, $status, $reason): void {
            $before = $this->lockOpen($id)['status'];

            if (! $status->isOpen()) {
                $this->quotes->withdrawSent($id);
            }

            $this->follow($id, $status);
            $this->audit->record('inquiry.status_changed', 'inquiry', $id, ['status' => $before], ['status' => $status->value, 'reason' => $reason]);
        });
    }

    /**
     * @param array<string, mixed> $item
     *
     * @return array<string, mixed>
     */
    private function item(array $item, int $index): array
    {
        $productId = Cast::int($item['product_id']);
        $quantity  = (int) $item['quantity'];
        $name      = Cast::text($item['product_name']);

        if ($productId === null && $name === null && $item['reference_url'] === null) {
            throw ApiException::validation(["items.{$index}.product_name" => 'Décrivez le produit, choisissez-le au catalogue ou collez un lien.']);
        }

        $product = $productId === null
            ? ['product_id' => null, 'variant_id' => null, 'name' => $name ?? 'Produit du lien fourni']
            : CatalogService::create()->requestable($productId, Cast::int($item['variant_id']), $quantity, "items.{$index}");

        return [
            'product_id'               => $product['product_id'],
            'variant_id'               => $product['variant_id'],
            'product_name_snapshot'    => mb_substr($product['name'], 0, 250),
            'reference_url'            => $item['reference_url'],
            'requested_quantity'       => $quantity,
            'requested_specifications' => $item['specifications'],
            'customer_note'            => Cast::text($item['note']),
            'unit_price_snapshot'      => $product['unit_price'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function staffItem(array $row): array
    {
        $price = $row['product_id'] === null || $row['variant_id'] === null
            ? null
            : VariantService::create()->priceFor((int) $row['product_id'], (int) $row['variant_id'], (int) $row['requested_quantity']);

        return InquiryData::staffItem($row, $price);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function content(array $row): array
    {
        return [
            'message'             => $row['message'],
            'preferred_currency'  => $row['preferred_currency'],
            'destination_address' => $this->addresses->recorded(Cast::int($row['destination_address_id'])),
            'items'               => array_map(InquiryData::item(...), $this->inquiries->items((int) $row['id'])),
        ];
    }

    /** @return array<string, mixed> */
    private function owned(int $id, int $customerId): array
    {
        $row = $this->find($id);

        return (int) $row['customer_id'] === $customerId ? $row : throw ApiException::notFound('Demande introuvable.');
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->inquiries->findInquiry($id) ?? throw ApiException::notFound('Demande introuvable.');
    }
}
