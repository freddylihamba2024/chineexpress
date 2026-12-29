<?php

namespace App\Modules\Logistics\Models;

use App\Models\BaseModel;

class ShippingPartnerModel extends BaseModel
{
    protected $table = 'shipping_partners';

    /** @return list<array<string, mixed>> */
    public function all(bool $activeOnly): array
    {
        return $this->db->query('SELECT * FROM shipping_partners' . ($activeOnly ? " WHERE status = 'active'" : '') . ' ORDER BY name, id')->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findPartner(int $id): ?array
    {
        return $this->db->query('SELECT * FROM shipping_partners WHERE id = ?', [$id])->getRowArray();
    }

    /** @param array<string, mixed> $data */
    public function add(array $data): int
    {
        return $this->insertRow($data);
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }
}
