<?php

namespace App\Modules\Logistics\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

/** Groupage : tables créées par la migration M9. */
class ShipmentGroupModel extends BaseModel
{
    protected $table = 'shipment_groups';

    public function isInstalled(): bool
    {
        return $this->db->tableExists($this->table);
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageOfGroups(?string $status, int $page, int $perPage): array
    {
        $builder = $this->listing();

        if ($status !== null) {
            $builder->where('g.status', $status);
        }

        return $this->pageOf($builder->orderBy('g.id', 'DESC'), $page, $perPage);
    }

    /** @return array<string, mixed>|null */
    public function findGroup(int $id): ?array
    {
        return $this->listing()->where('g.id', $id)->get()->getRowArray();
    }

    /** @return array<string, mixed>|null Ligne verrouillée jusqu'à la fin de la transaction */
    public function lock(int $id): ?array
    {
        return $this->db->query('SELECT * FROM shipment_groups WHERE id = ? FOR UPDATE', [$id])->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function members(int $id): array
    {
        return $this->db->query(
            'SELECT gi.shipment_id, gi.cost_share, s.shipment_number, s.status, s.order_id, o.order_number, u.first_name, u.last_name,
                    SUM(si.package_count) AS package_count, SUM(si.weight_kg) AS weight_kg, SUM(si.volume_m3) AS volume_m3,
                    SUM(si.weight_kg IS NULL) AS missing_weight, SUM(si.volume_m3 IS NULL) AS missing_volume
               FROM shipment_group_items gi
               JOIN shipments s ON s.id = gi.shipment_id
               JOIN orders o ON o.id = s.order_id
               JOIN users u ON u.id = o.customer_id
               JOIN shipment_items si ON si.shipment_id = s.id
              WHERE gi.group_id = ?
              GROUP BY gi.shipment_id, gi.cost_share, s.shipment_number, s.status, s.order_id, o.order_number, u.first_name, u.last_name
              ORDER BY gi.shipment_id',
            [$id],
        )->getResultArray();
    }

    /** @param array<string, mixed> $data */
    public function open(array $data): int
    {
        return $this->insertNumbered('group_number', 'GRP', $data);
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }

    public function groupOf(int $shipmentId): ?int
    {
        $row = $this->db->query('SELECT group_id FROM shipment_group_items WHERE shipment_id = ?', [$shipmentId])->getRowArray();

        return $row === null ? null : (int) $row['group_id'];
    }

    public function addMember(int $id, int $shipmentId): void
    {
        $this->db->query('INSERT INTO shipment_group_items (shipment_id, group_id) VALUES (?, ?)', [$shipmentId, $id]);
    }

    /** @param int|null $shipmentId Null : toutes les expéditions du groupage */
    public function removeMembers(int $id, ?int $shipmentId = null): void
    {
        $this->db->query('DELETE FROM shipment_group_items WHERE group_id = ? AND (? IS NULL OR shipment_id = ?)', [$id, $shipmentId, $shipmentId]);
    }

    public function setShare(int $shipmentId, string $share): void
    {
        $this->db->query('UPDATE shipment_group_items SET cost_share = ? WHERE shipment_id = ?', [$share, $shipmentId]);
    }

    private function listing(): BaseBuilder
    {
        return $this->db->table('shipment_groups g')
            ->select('g.*, p.name AS partner_name')
            ->select('(SELECT COUNT(*) FROM shipment_group_items gi WHERE gi.group_id = g.id) AS shipment_count', false)
            ->select('(SELECT SUM(si.weight_kg) FROM shipment_group_items gi JOIN shipment_items si ON si.shipment_id = gi.shipment_id WHERE gi.group_id = g.id) AS weight_kg', false)
            ->select('(SELECT SUM(si.volume_m3) FROM shipment_group_items gi JOIN shipment_items si ON si.shipment_id = gi.shipment_id WHERE gi.group_id = g.id) AS volume_m3', false)
            ->join('shipping_partners p', 'p.id = g.shipping_partner_id', 'left');
    }
}
