<?php

namespace App\Modules\Orders\Models;

use App\Models\BaseModel;

/** Argent reçu et coûts réels des commandes. Les requêtes acceptent plusieurs commandes, pour le rapport. */
class ProfitModel extends BaseModel
{
    private const ENGAGED = "('approved', 'sent', 'partially_paid', 'paid', 'in_progress', 'received')";

    private const ORDERS = 'SELECT o.id, o.order_number, o.order_status, o.total_amount, o.amount_paid, o.shipping_amount, u.first_name, u.last_name,
               (SELECT COALESCE(SUM(' . OrderModel::NET . '), 0) FROM payments p ' . OrderModel::REFUNDS . "
                 WHERE p.order_id = o.id AND p.purpose = 'merchandise' AND p.status IN ('successful', 'refunded')) AS merchandise_received,
               (SELECT COALESCE(SUM(" . OrderModel::NET . '), 0) FROM payments p ' . OrderModel::REFUNDS . "
                 WHERE p.order_id = o.id AND p.purpose = 'shipping' AND p.status IN ('successful', 'refunded')) AS shipping_received,
               EXISTS (SELECT 1 FROM order_items it WHERE it.order_id = o.id AND it.quantity > (
                 SELECT COALESCE(SUM(pi.quantity), 0) FROM purchase_order_items pi JOIN purchase_orders po ON po.id = pi.purchase_order_id
                  WHERE pi.order_item_id = it.id AND po.status IN " . self::ENGAGED . ")) AS lacks_purchase,
               (SELECT COUNT(*) FROM shipments s WHERE s.order_id = o.id AND s.status <> 'cancelled') AS shipments,
               (SELECT COUNT(*) FROM shipments s WHERE s.order_id = o.id AND s.status <> 'cancelled' AND s.shipping_cost IS NULL) AS shipments_without_cost,
               IF(o.order_status = 'cancelled', (SELECT MAX(h.changed_at) FROM order_status_history h WHERE h.order_id = o.id AND h.new_status = 'cancelled'), o.completed_at) AS closed_at
          FROM orders o JOIN users u ON u.id = o.customer_id";

    protected $table = 'order_costs';

    /** @return array<string, mixed>|null */
    public function order(int $id): ?array
    {
        return $this->db->query(self::ORDERS . ' WHERE o.id = ?', [$id])->getRowArray();
    }

    /** @return list<array<string, mixed>> Commandes terminées ou annulées sur la période, la plus récente d'abord */
    public function closedBetween(string $from, string $to): array
    {
        return $this->db->query(
            self::ORDERS . " WHERE o.order_status IN ('completed', 'cancelled') HAVING closed_at BETWEEN ? AND ? ORDER BY closed_at DESC, o.id DESC",
            [$from, $to],
        )->getResultArray();
    }

    /**
     * Versements réussis, même si l'achat a ensuite été annulé.
     *
     * @param non-empty-list<int> $orderIds
     *
     * @return list<array{order_id: string, amount: string, currency_code: string, spent_at: string|null}>
     */
    public function paidToSuppliers(array $orderIds): array
    {
        return $this->db->query(
            "SELECT po.order_id, d.amount, d.currency_code, d.paid_at AS spent_at
               FROM supplier_disbursements d JOIN purchase_orders po ON po.id = d.purchase_order_id
              WHERE d.status = 'successful' AND po.order_id IN ?",
            [$orderIds],
        )->getResultArray();
    }

    /**
     * Reste à verser sur les achats engagés.
     *
     * @param non-empty-list<int> $orderIds
     *
     * @return list<array{order_id: string, amount: string, currency_code: string, spent_at: null}>
     */
    public function owedToSuppliers(array $orderIds): array
    {
        return $this->db->query(
            "SELECT po.order_id, po.currency_code, po.total_amount - COALESCE(SUM(d.amount), 0) AS amount, NULL AS spent_at
               FROM purchase_orders po LEFT JOIN supplier_disbursements d ON d.purchase_order_id = po.id AND d.status = 'successful'
              WHERE po.order_id IN ? AND po.status IN " . self::ENGAGED . '
              GROUP BY po.id, po.order_id, po.currency_code, po.total_amount HAVING amount > 0',
            [$orderIds],
        )->getResultArray();
    }

    /**
     * Coût payé au transporteur ; celui d'un groupage y est déjà réparti.
     *
     * @param non-empty-list<int> $orderIds
     *
     * @return list<array{order_id: string, amount: string, currency_code: string, spent_at: string}>
     */
    public function paidToCarriers(array $orderIds): array
    {
        return $this->db->query(
            "SELECT order_id, shipping_cost AS amount, COALESCE(currency_code, 'USD') AS currency_code, COALESCE(departed_at, created_at) AS spent_at
               FROM shipments WHERE status <> 'cancelled' AND shipping_cost IS NOT NULL AND order_id IN ?",
            [$orderIds],
        )->getResultArray();
    }

    /**
     * @param non-empty-list<int> $orderIds
     *
     * @return list<array<string, mixed>>
     */
    public function costs(array $orderIds): array
    {
        return $this->db->query(
            'SELECT c.*, u.first_name, u.last_name FROM order_costs c JOIN users u ON u.id = c.created_by WHERE c.order_id IN ? ORDER BY c.id',
            [$orderIds],
        )->getResultArray();
    }

    /** @param array<string, mixed> $data */
    public function addCost(array $data): int
    {
        return $this->insertRow($data);
    }

    /** @return array<string, mixed>|null */
    public function findCost(int $id, int $orderId): ?array
    {
        return $this->db->query('SELECT * FROM order_costs WHERE id = ? AND order_id = ?', [$id, $orderId])->getRowArray();
    }

    public function removeCost(int $id): void
    {
        $this->db->query('DELETE FROM order_costs WHERE id = ?', [$id]);
    }
}
