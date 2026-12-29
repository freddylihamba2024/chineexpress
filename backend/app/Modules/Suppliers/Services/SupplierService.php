<?php

namespace App\Modules\Suppliers\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\Money;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Administration\Services\ReferenceService;
use App\Modules\Products\Services\ProductService;
use App\Modules\Suppliers\DTO\SupplierData;
use App\Modules\Suppliers\Models\SupplierModel;

final class SupplierService
{
    public function __construct(
        private readonly SupplierModel $suppliers,
        private readonly ReferenceService $references,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(model(SupplierModel::class), ReferenceService::create(), AuditService::create());
    }

    /**
     * @param array{search: ?string, type: ?string, verification: ?string, status: ?string} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function page(array $filters, int $page, int $perPage): array
    {
        $result         = $this->suppliers->pageOfSuppliers($filters, $page, $perPage);
        $result['rows'] = array_map(SupplierData::row(...), $result['rows']);

        return $result;
    }

    /** @return list<array<string, mixed>> Nom et ville seulement : le partenaire n'accède pas aux contacts */
    public function options(?string $search): array
    {
        return array_map(SupplierData::option(...), $this->suppliers->options($search, 50));
    }

    /** @return array<string, mixed> */
    public function details(int $id): array
    {
        return SupplierData::details($this->find($id), $this->suppliers->contacts($id), $this->suppliers->products($id));
    }

    /** @return list<array<string, mixed>> */
    public function suppliersOf(int $productId): array
    {
        return array_map(SupplierData::ofProduct(...), $this->suppliers->suppliersOf($productId));
    }

    /**
     * Un nouveau fournisseur est toujours « non vérifié ».
     *
     * @param array<string, mixed> $data contacts : liste facultative
     */
    public function add(array $data): int
    {
        $row = $this->row($data);

        return $this->suppliers->atomic(function () use ($row, $data): int {
            $id = $this->suppliers->add($row);
            $this->suppliers->replaceContacts($id, self::contacts($data['contacts']));
            $this->audit->record('supplier.created', 'supplier', $id, null, ['name' => $row['name']]);

            return $id;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $before = $this->find($id);
        $row    = $this->row($data);

        $this->suppliers->atomic(function () use ($id, $row, $data, $before): void {
            $this->suppliers->change($id, $row);
            $this->suppliers->replaceContacts($id, self::contacts($data['contacts']));
            $this->audit->record('supplier.updated', 'supplier', $id, ['name' => $before['name'], 'profile_url' => $before['profile_url']], ['name' => $row['name'], 'profile_url' => $row['profile_url']]);
        });
    }

    public function changeStatus(int $id, string $status): void
    {
        $before = $this->find($id)['status'];
        $this->suppliers->change($id, ['status' => $status]);
        $this->audit->record('supplier.status_changed', 'supplier', $id, ['status' => $before], ['status' => $status]);
    }

    public function changeVerification(int $id, string $status): void
    {
        $before = $this->find($id)['verification_status'];
        $this->suppliers->change($id, ['verification_status' => $status]);
        $this->audit->record('supplier.verification_changed', 'supplier', $id, ['verification' => $before], ['verification' => $status]);
    }

    /** @param array<string, mixed> $data */
    public function linkProduct(int $id, int $productId, array $data): void
    {
        $this->find($id);
        ProductService::create()->assertExists($productId);

        $this->suppliers->atomic(function () use ($id, $productId, $data): void {
            $this->suppliers->linkProduct($id, $productId, [
                'supplier_product_url' => $data['supplier_product_url'],
                'supplier_sku'         => $data['supplier_sku'],
                'current_unit_price'   => $data['current_unit_price'] === null ? null : Money::of($data['current_unit_price']),
                'currency_code'        => $data['current_unit_price'] === null ? null : ($data['currency_code'] ?? 'CNY'),
                'moq'                  => Cast::int($data['moq']) ?? 1,
                'lead_time_days'       => Cast::int($data['lead_time_days']),
                'is_preferred'         => $data['is_preferred'] ? 1 : 0,
                'status'               => $data['status'] ?? 'unverified',
            ]);
            $this->audit->record('supplier.product_linked', 'supplier', $id, null, ['product_id' => $productId, 'price' => $data['current_unit_price']]);
        });
    }

    /** Un fournisseur bloqué, inactif ou refusé ne peut pas recevoir de nouvelle affaire. */
    public function assertUsable(int $id): void
    {
        $row = $this->suppliers->findSupplier($id);

        if ($row === null || $row['status'] !== 'active' || $row['verification_status'] === 'rejected') {
            throw ApiException::validation(['supplier_id' => 'Fournisseur introuvable, inactif ou refusé.']);
        }
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->suppliers->findSupplier($id) ?? throw ApiException::notFound('Fournisseur introuvable.');
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function row(array $data): array
    {
        $countryId = Cast::int($data['country_id'] ?? null) ?? $this->references->countryId('CN');
        $this->references->assertPlace($countryId, null, null);

        return [
            'name'                 => trim($data['name']),
            'supplier_type'        => $data['supplier_type'] ?? 'other',
            'country_id'           => $countryId,
            'city_id'              => $this->references->cityId($countryId, $data['city']),
            'platform_id'          => $data['profile_url'] === null ? null : $this->references->platformIdForUrl($data['profile_url']),
            'external_supplier_id' => $data['external_supplier_id'] ?? null,
            'website_url'          => $data['website_url'] ?? null,
            'profile_url'          => $data['profile_url'],
            'notes'                => $data['notes'],
        ];
    }

    /**
     * @param list<array<string, mixed>> $contacts
     *
     * @return list<array<string, mixed>>
     */
    private static function contacts(array $contacts): array
    {
        return array_map(static fn (array $contact, int $index): array => ['is_primary' => $index === 0 ? 1 : 0] + $contact, $contacts, array_keys($contacts));
    }
}
