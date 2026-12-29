<?php

namespace App\Modules\Logistics\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

class ShipmentModel extends BaseModel
{
    protected $table = 'shipments';

    /**
     * @param array{status?: ?string, mode?: ?string, search?: ?string, order_id?: ?int} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageOfShipments(array $filters, int $page, int $perPage): array
    {
        $builder = $this->listing();

        foreach (['status' => 's.status', 'mode' => 's.transport_mode', 'order_id' => 's.order_id'] as $filter => $column) {
            if (($filters[$filter] ?? null) !== null) {
                $builder->where($column, $filters[$filter]);
            }
        }

        if (($search = $filters['search'] ?? null) !== null) {
            $builder->groupStart()->like('s.shipment_number', $search)->orLike('s.tracking_number', $search)->orLike('o.order_number', $search)
                ->orLike('u.first_name', $search)->orLike('u.last_name', $search)->groupEnd();
        }

        return $this->pageOf($builder->orderBy('s.id', 'DESC'), $page, $perPage);
    }

    /** @return list<array<string, mixed>> */
    public function listOfOrder(int $orderId): array
    {
        return $this->listing()->where('s.order_id', $orderId)->where('s.status <>', 'cancelled')->orderBy('s.id')->get()->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findShipment(int $id): ?array
    {
        return $this->listing()->where('s.id', $id)->get()->getRowArray();
    }

    /** @return array<string, mixed>|null Ligne verrouillée jusqu'à la fin de la transaction */
    public function lock(int $id): ?array
    {
        return $this->db->query('SELECT * FROM shipments WHERE id = ? FOR UPDATE', [$id])->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function items(int $id): array
    {
        return $this->db->query(
            'SELECT si.*, oi.product_name_snapshot FROM shipment_items si JOIN order_items oi ON oi.id = si.order_item_id WHERE si.shipment_id = ? ORDER BY si.id',
            [$id],
        )->getResultArray();
    }

    /**
     * Articles d'une commande avec la quantité déjà expédiée.
     *
     * @param int $exceptId Expédition en cours de modification, 0 sinon
     *
     * @return list<array<string, mixed>>
     */
    public function orderItems(int $orderId, int $exceptId): array
    {
        return $this->db->query(
            "SELECT oi.id, oi.quantity,
                    (SELECT COALESCE(SUM(si.quantity), 0) FROM shipment_items si JOIN shipments s ON s.id = si.shipment_id
                      WHERE si.order_item_id = oi.id AND s.status <> 'cancelled' AND s.id <> ?) AS shipped
               FROM order_items oi WHERE oi.order_id = ?",
            [$exceptId, $orderId],
        )->getResultArray();
    }

    /** @param array<string, mixed> $data */
    public function open(array $data): int
    {
        return $this->insertNumbered('shipment_number', 'EXP', $data);
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }

    /** @param list<array<string, mixed>> $items */
    public function replaceItems(int $id, array $items): void
    {
        $this->db->query('DELETE FROM shipment_items WHERE shipment_id = ?', [$id]);

        foreach ($items as $item) {
            $this->db->table('shipment_items')->insert(['shipment_id' => $id] + $item);
        }
    }

    public function addEvent(int $id, string $status, ?string $location, ?string $description, string $eventAt): void
    {
        $this->db->table('shipment_tracking_events')->insert([
            'shipment_id' => $id,
            'status'      => $status,
            'location'    => $location,
            'description' => $description,
            'event_at'    => $eventAt,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function events(int $id): array
    {
        return $this->db->query('SELECT * FROM shipment_tracking_events WHERE shipment_id = ? ORDER BY event_at, id', [$id])->getResultArray();
    }

    /** Toutes les quantités commandées ont été remises au client. */
    public function isOrderDelivered(int $orderId): bool
    {
        return $this->db->query(
            "SELECT 1 FROM order_items oi WHERE oi.order_id = ? AND oi.quantity >
                (SELECT COALESCE(SUM(si.quantity), 0) FROM shipment_items si JOIN shipments s ON s.id = si.shipment_id
                  WHERE si.order_item_id = oi.id AND s.status = 'delivered') LIMIT 1",
            [$orderId],
        )->getRowArray() === null;
    }

    private function listing(): BaseBuilder
    {
        return $this->db->table('shipments s')
            ->select('s.*, o.order_number, o.customer_id, o.delivery_address_id, u.first_name, u.last_name, p.name AS partner_name, x.package_count, x.weight_kg, x.volume_m3')
            ->join('orders o', 'o.id = s.order_id')
            ->join('users u', 'u.id = o.customer_id')
            ->join('shipping_partners p', 'p.id = s.shipping_partner_id', 'left')
            ->join(
                '(SELECT shipment_id, SUM(package_count) AS package_count, SUM(weight_kg) AS weight_kg, SUM(volume_m3) AS volume_m3 FROM shipment_items GROUP BY shipment_id) x',
                'x.shipment_id = s.id',
                'left',
            );
    }
}
