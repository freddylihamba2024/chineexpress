<?php

namespace App\Modules\Orders\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

class OrderModel extends BaseModel
{
    /** Montant net d'un paiement p en devise de la commande, remboursements r déduits. */
    private const NET = 'ROUND(p.order_currency_amount * (p.amount - COALESCE(r.refunded, 0)) / p.amount, 2)';

    private const REFUNDS = "LEFT JOIN (SELECT payment_id, SUM(amount) AS refunded FROM refunds WHERE status = 'completed' GROUP BY payment_id) r ON r.payment_id = p.id";

    protected $table = 'orders';

    /**
     * @param array{status?: ?string, payment_status?: ?string, search?: ?string, customer_id?: ?int} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageOfOrders(array $filters, int $page, int $perPage): array
    {
        $builder = $this->listing();

        foreach (['status' => 'o.order_status', 'payment_status' => 'o.payment_status', 'customer_id' => 'o.customer_id'] as $filter => $column) {
            if (($filters[$filter] ?? null) !== null) {
                $builder->where($column, $filters[$filter]);
            }
        }

        if (($search = $filters['search'] ?? null) !== null) {
            $builder->groupStart()->like('o.order_number', $search)->orLike('u.first_name', $search)->orLike('u.last_name', $search)
                ->orWhere('EXISTS (SELECT 1 FROM order_items x WHERE x.order_id = o.id AND x.product_name_snapshot LIKE '
                    . $this->db->escape('%' . $this->db->escapeLikeString($search) . '%') . " ESCAPE '!')", null, false)
                ->groupEnd();
        }

        return $this->pageOf($builder->orderBy('o.id', 'DESC'), $page, $perPage);
    }

    /** @return array<string, mixed>|null */
    public function findOrder(int $id): ?array
    {
        return $this->listing()->where('o.id', $id)->get()->getRowArray();
    }

    /** @return array<string, mixed>|null Ligne verrouillée jusqu'à la fin de la transaction */
    public function lock(int $id): ?array
    {
        return $this->db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id])->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function items(int $id): array
    {
        return $this->db->query(
            'SELECT it.*, (SELECT g.image_url FROM product_images g WHERE g.product_id = it.product_id ORDER BY g.is_primary DESC, g.sort_order, g.id LIMIT 1) AS image_url
               FROM order_items it WHERE it.order_id = ? ORDER BY it.id',
            [$id],
        )->getResultArray();
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    public function open(array $data, array $items): int
    {
        $id = $this->insertNumbered('order_number', 'CE', $data);

        foreach ($items as $item) {
            $this->db->table('order_items')->insert(['order_id' => $id] + $item);
        }

        return $id;
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }

    public function addHistory(int $id, ?string $old, string $new, ?string $note, ?int $userId): void
    {
        $this->db->table('order_status_history')->insert([
            'order_id'   => $id,
            'old_status' => $old,
            'new_status' => $new,
            'note'       => $note === null ? null : mb_substr($note, 0, 1000),
            'changed_by' => $userId,
            'changed_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function history(int $id): array
    {
        return $this->db->query(
            'SELECT h.old_status, h.new_status, h.note, h.changed_at, u.first_name, u.last_name
               FROM order_status_history h LEFT JOIN users u ON u.id = h.changed_by WHERE h.order_id = ? ORDER BY h.id',
            [$id],
        )->getResultArray();
    }

    /** Étape quittée lors de la dernière mise en pause. */
    public function statusBeforeHold(int $id): ?string
    {
        return $this->db->query(
            "SELECT old_status FROM order_status_history WHERE order_id = ? AND new_status = 'on_hold' ORDER BY id DESC LIMIT 1",
            [$id],
        )->getRowArray()['old_status'] ?? null;
    }

    /** @return array{paid: string, kept: string, has_refund: bool} Paiements validés de ce type : « paid » déduit les remboursements, « kept » n'exclut que les paiements remboursés en entier */
    public function received(int $id, string $purpose): array
    {
        $row = $this->db->query(
            'SELECT COALESCE(SUM(' . self::NET . '), 0) AS paid,
                    COALESCE(SUM(CASE WHEN p.status = \'successful\' THEN p.order_currency_amount END), 0) AS kept,
                    COALESCE(SUM(r.refunded), 0) > 0 AS has_refund
               FROM payments p ' . self::REFUNDS . "
              WHERE p.order_id = ? AND p.purpose = ? AND p.status IN ('successful', 'refunded')",
            [$id, $purpose],
        )->getRowArray();

        return ['paid' => $row['paid'], 'kept' => $row['kept'], 'has_refund' => (bool) $row['has_refund']];
    }

    /** Montant déclaré par le client et pas encore vérifié. */
    public function pendingAmount(int $id, string $purpose): string
    {
        return $this->db->query(
            "SELECT COALESCE(SUM(order_currency_amount), 0) AS n FROM payments WHERE order_id = ? AND purpose = ? AND status = 'pending'",
            [$id, $purpose],
        )->getRowArray()['n'];
    }

    /** Un achat approuvé engage l'entreprise auprès du fournisseur. */
    public function hasActivePurchase(int $id): bool
    {
        return $this->db->query(
            "SELECT 1 FROM purchase_orders WHERE order_id = ? AND status NOT IN ('draft', 'pending_approval', 'cancelled') LIMIT 1",
            [$id],
        )->getRowArray() !== null;
    }

    public function hasActiveShipment(int $id): bool
    {
        return $this->db->query("SELECT 1 FROM shipments WHERE order_id = ? AND status <> 'cancelled' LIMIT 1", [$id])->getRowArray() !== null;
    }

    private function listing(): BaseBuilder
    {
        return $this->db->table('orders o')
            ->select('o.*, q.quote_number, q.inquiry_id, i.inquiry_number, u.first_name, u.last_name, u.phone AS customer_phone')
            ->select('(SELECT COALESCE(SUM(' . self::NET . '), 0) FROM payments p ' . self::REFUNDS
                . " WHERE p.order_id = o.id AND p.purpose = 'shipping' AND p.status IN ('successful', 'refunded')) AS shipping_paid", false)
            ->select('(SELECT COUNT(*) FROM order_items x WHERE x.order_id = o.id) AS item_count', false)
            ->select('(SELECT x.product_name_snapshot FROM order_items x WHERE x.order_id = o.id ORDER BY x.id LIMIT 1) AS first_item', false)
            ->join('users u', 'u.id = o.customer_id')
            ->join('customer_quotes q', 'q.id = o.quote_id', 'left')
            ->join('inquiries i', 'i.id = q.inquiry_id', 'left');
    }
}
