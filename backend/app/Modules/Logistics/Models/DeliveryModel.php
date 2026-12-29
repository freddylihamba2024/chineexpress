<?php

namespace App\Modules\Logistics\Models;

use App\Models\BaseModel;

class DeliveryModel extends BaseModel
{
    protected $table = 'deliveries';

    private const SELECT = 'SELECT d.*, c.confirmed_by_name, c.confirmation_type, c.notes AS confirmation_notes, c.confirmed_at
        FROM deliveries d LEFT JOIN delivery_confirmations c ON c.id = (SELECT MAX(x.id) FROM delivery_confirmations x WHERE x.delivery_id = d.id)';

    /** @return list<array<string, mixed>> */
    public function listOf(int $shipmentId): array
    {
        return $this->db->query(self::SELECT . ' WHERE d.shipment_id = ? ORDER BY d.id', [$shipmentId])->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findDelivery(int $id): ?array
    {
        return $this->db->query(self::SELECT . ' WHERE d.id = ?', [$id])->getRowArray();
    }

    public function hasActive(int $shipmentId): bool
    {
        return $this->db->query("SELECT 1 FROM deliveries WHERE shipment_id = ? AND delivery_status <> 'returned' LIMIT 1", [$shipmentId])->getRowArray() !== null;
    }

    /** @param array<string, mixed> $data */
    public function plan(array $data): int
    {
        return $this->insertRow($data);
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }

    /** @param array<string, mixed> $data */
    public function confirm(int $id, array $data): void
    {
        $this->db->table('delivery_confirmations')->insert(['delivery_id' => $id] + $data);
    }
}
