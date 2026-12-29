<?php

namespace App\Modules\Logistics\Services;

use App\Exceptions\ApiException;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Logistics\DTO\ShippingPartnerData;
use App\Modules\Logistics\Models\ShippingPartnerModel;

/** Transporteurs et transitaires. */
final class ShippingPartnerService
{
    public function __construct(private readonly ShippingPartnerModel $partners, private readonly AuditService $audit)
    {
    }

    public static function create(): self
    {
        return new self(model(ShippingPartnerModel::class), AuditService::create());
    }

    /** @return list<array<string, mixed>> */
    public function all(bool $activeOnly): array
    {
        return array_map(ShippingPartnerData::from(...), $this->partners->all($activeOnly));
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function add(array $data): array
    {
        $id = $this->partners->add(self::row($data));
        $this->audit->record('shipping_partner.created', 'shipping_partner', $id, null, ['name' => $data['name']]);

        return ShippingPartnerData::from($this->find($id));
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function update(int $id, array $data): array
    {
        $before = $this->find($id);
        $this->partners->change($id, self::row($data));
        $this->audit->record('shipping_partner.updated', 'shipping_partner', $id, ['name' => $before['name'], 'status' => $before['status']], ['name' => $data['name'], 'status' => $data['status'] ?? 'active']);

        return ShippingPartnerData::from($this->find($id));
    }

    public function assertUsable(?int $id): void
    {
        if ($id !== null && ($this->partners->findPartner($id)['status'] ?? null) !== 'active') {
            throw ApiException::validation(['shipping_partner_id' => 'Transporteur introuvable ou inactif.']);
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private static function row(array $data): array
    {
        return ['name' => trim($data['name']), 'service_type' => $data['service_type'] ?? 'other', 'status' => $data['status'] ?? 'active'] + $data;
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->partners->findPartner($id) ?? throw ApiException::notFound('Transporteur introuvable.');
    }
}
