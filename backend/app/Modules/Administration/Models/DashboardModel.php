<?php

namespace App\Modules\Administration\Models;

use App\Models\BaseModel;

/** Chiffres des tableaux de bord et des rapports, en lecture seule. */
class DashboardModel extends BaseModel
{
    protected $table = 'orders';

    /** @return array<string, mixed> */
    public function customer(int $customerId): array
    {
        return $this->db->query(
            "SELECT (SELECT COUNT(*) FROM inquiries WHERE customer_id = :id: AND status IN ('submitted', 'under_review', 'supplier_search', 'quoted')) AS open_inquiries,
                    (SELECT COUNT(*) FROM customer_quotes WHERE customer_id = :id: AND status = 'sent' AND valid_until >= UTC_TIMESTAMP()) AS quotes_to_answer,
                    (SELECT COUNT(*) FROM orders WHERE customer_id = :id: AND order_status NOT IN ('completed', 'cancelled')) AS active_orders,
                    (SELECT COALESCE(SUM(GREATEST(total_amount - amount_paid, 0)), 0) FROM orders WHERE customer_id = :id: AND order_status = 'awaiting_payment') AS amount_due",
            ['id' => $customerId],
        )->getRowArray();
    }

    /** @return array<string, mixed> */
    public function partner(int $partnerId): array
    {
        return $this->db->query(
            "SELECT (SELECT COUNT(*) FROM inquiries WHERE sourcing_assigned_to = :id: AND status = 'supplier_search') AS inquiries_in_progress,
                    (SELECT COUNT(*) FROM inquiries i WHERE i.sourcing_assigned_to = :id: AND i.status = 'supplier_search' AND NOT EXISTS (
                        SELECT 1 FROM supplier_quotes q JOIN inquiry_items it ON it.id = q.inquiry_item_id WHERE it.inquiry_id = i.id)) AS inquiries_without_quote,
                    COALESCE(SUM(procurement_status NOT IN ('shipped', 'issue')), 0) AS purchases_in_progress,
                    COALESCE(SUM(procurement_status = 'issue'), 0) AS purchases_with_issue,
                    COALESCE(SUM(procurement_status IN ('goods_ready', 'awaiting_shipment')), 0) AS purchases_ready,
                    COALESCE(SUM(expected_ready_at < UTC_TIMESTAMP() AND procurement_status IN ('pending', 'supplier_payment', 'supplier_confirmed', 'in_preparation')), 0) AS purchases_late
               FROM purchase_orders WHERE assigned_to = :id: AND status IN ('approved', 'sent', 'partially_paid', 'paid', 'in_progress')",
            ['id' => $partnerId],
        )->getRowArray();
    }

    /** @return array<string, int> Nombre de lignes par statut */
    public function countByStatus(string $entity): array
    {
        $sql = match ($entity) {
            'inquiries'     => 'SELECT status AS s, COUNT(*) AS n FROM inquiries GROUP BY status',
            'quotes'        => "SELECT IF(status = 'sent' AND valid_until < UTC_TIMESTAMP(), 'expired', status) AS s, COUNT(*) AS n FROM customer_quotes GROUP BY s",
            'orders'        => 'SELECT order_status AS s, COUNT(*) AS n FROM orders GROUP BY order_status',
            'purchases'     => 'SELECT status AS s, COUNT(*) AS n FROM purchase_orders GROUP BY status',
            'shipments'     => 'SELECT status AS s, COUNT(*) AS n FROM shipments GROUP BY status',
            'conversations' => 'SELECT status AS s, COUNT(*) AS n FROM conversations GROUP BY status',
        };

        return array_map(intval(...), array_column($this->db->query($sql)->getResultArray(), 'n', 's'));
    }

    /** @return array<string, mixed> */
    public function alerts(): array
    {
        return $this->db->query(
            "SELECT (SELECT COUNT(*) FROM inquiries WHERE status = 'submitted' AND assigned_to IS NULL) AS unassigned_inquiries,
                    (SELECT COUNT(*) FROM purchase_orders WHERE procurement_status = 'issue' AND status <> 'cancelled') AS purchases_with_issue,
                    (SELECT COUNT(*) FROM payments WHERE status = 'pending') AS pending_payments,
                    (SELECT COALESCE(SUM(order_currency_amount), 0) FROM payments WHERE status = 'pending') AS pending_amount,
                    (SELECT COUNT(*) FROM refunds WHERE status IN ('requested', 'approved', 'processing')) AS open_refunds,
                    (SELECT COUNT(*) FROM users WHERE account_type <> 'staff' AND deleted_at IS NULL) AS customers,
                    (SELECT COUNT(*) FROM users WHERE account_type <> 'staff' AND deleted_at IS NULL AND created_at >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')) AS new_customers",
        )->getRowArray();
    }

    /**
     * Paiements confirmés, à la date de leur vérification.
     *
     * @return array{merchandise: string, shipping: string}
     */
    public function received(string $from, string $to): array
    {
        return $this->db->query(
            "SELECT COALESCE(SUM(IF(purpose = 'merchandise', order_currency_amount, 0)), 0) AS merchandise,
                    COALESCE(SUM(IF(purpose = 'shipping', order_currency_amount, 0)), 0) AS shipping
               FROM payments WHERE status IN ('successful', 'refunded') AND verified_at BETWEEN ? AND ?",
            [$from, $to],
        )->getRowArray();
    }

    /** Remboursements versés sur la période, convertis au taux du paiement. */
    public function refunded(string $from, string $to): string
    {
        return $this->db->query(
            "SELECT COALESCE(SUM(ROUND(p.order_currency_amount * r.amount / p.amount, 2)), 0) AS n
               FROM refunds r JOIN payments p ON p.id = r.payment_id WHERE r.status = 'completed' AND r.processed_at BETWEEN ? AND ?",
            [$from, $to],
        )->getRowArray()['n'];
    }

    /** @return array<string, mixed> Commandes confirmées sur la période */
    public function sales(string $from, string $to): array
    {
        return $this->db->query(
            "SELECT COUNT(*) AS orders, COALESCE(SUM(merchandise_subtotal), 0) AS merchandise, COALESCE(SUM(service_fee), 0) AS service_fees,
                    COALESCE(SUM(other_fees), 0) AS other_fees, COALESCE(SUM(total_amount), 0) AS total
               FROM orders WHERE confirmed_at BETWEEN ? AND ? AND order_status <> 'cancelled'",
            [$from, $to],
        )->getRowArray();
    }

    /** @return list<array<string, mixed>> Paiements reçus par jour ou par mois */
    public function receivedSeries(string $from, string $to, bool $byMonth): array
    {
        return $this->db->query(
            "SELECT DATE_FORMAT(verified_at, ?) AS period, SUM(order_currency_amount) AS amount, COUNT(*) AS payments
               FROM payments WHERE status IN ('successful', 'refunded') AND verified_at BETWEEN ? AND ? GROUP BY period ORDER BY period",
            [$byMonth ? '%Y-%m' : '%Y-%m-%d', $from, $to],
        )->getResultArray();
    }

    /** @return list<array<string, mixed>> */
    public function topProducts(string $from, string $to, int $limit): array
    {
        return $this->db->query(
            "SELECT it.product_name_snapshot AS product_name, SUM(it.quantity) AS quantity, SUM(it.line_total) AS amount
               FROM order_items it JOIN orders o ON o.id = it.order_id
              WHERE o.confirmed_at BETWEEN ? AND ? AND o.order_status <> 'cancelled'
              GROUP BY it.product_name_snapshot ORDER BY amount DESC LIMIT ?",
            [$from, $to, $limit],
        )->getResultArray();
    }

    /** @return list<array<string, mixed>> Versements réussis aux fournisseurs, par devise */
    public function disbursed(string $from, string $to): array
    {
        return $this->db->query(
            "SELECT currency_code, SUM(amount) AS amount FROM supplier_disbursements WHERE status = 'successful' AND paid_at BETWEEN ? AND ? GROUP BY currency_code ORDER BY currency_code",
            [$from, $to],
        )->getResultArray();
    }
}
