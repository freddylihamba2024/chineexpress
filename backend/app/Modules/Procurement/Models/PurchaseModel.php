<?php

namespace App\Modules\Procurement\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

class PurchaseModel extends BaseModel
{
    private const ENGAGED = "('approved', 'sent', 'partially_paid', 'paid', 'in_progress', 'received')";

    protected $table = 'purchase_orders';

    /**
     * @param array{status?: ?string, step?: ?string, search?: ?string, order_id?: ?int, supplier_id?: ?int, partner_id?: ?int} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageOfPurchases(array $filters, int $page, int $perPage): array
    {
        $builder = $this->listing();
        $columns = ['status' => 'po.status', 'step' => 'po.procurement_status', 'order_id' => 'po.order_id', 'supplier_id' => 'po.supplier_id', 'partner_id' => 'po.assigned_to'];

        foreach ($columns as $filter => $column) {
            if (($filters[$filter] ?? null) !== null) {
                $builder->where($column, $filters[$filter]);
            }
        }

        $isPartner = ($filters['partner_id'] ?? null) !== null;

        if ($isPartner) {
            $builder->where('po.status IN ' . self::ENGAGED, null, false);
        }

        if (($search = $filters['search'] ?? null) !== null) {
            $builder->groupStart()->like('po.purchase_order_number', $search)->orLike('s.name', $search)->orLike('i.inquiry_number', $search);

            if (! $isPartner) {
                $builder->orLike('o.order_number', $search);
            }

            $builder->groupEnd();
        }

        return $this->pageOf($builder->orderBy('po.id', 'DESC'), $page, $perPage);
    }

    /** @return array<string, mixed>|null */
    public function findPurchase(int $id): ?array
    {
        return $this->listing()->where('po.id', $id)->get()->getRowArray();
    }

    /** @return array<string, mixed>|null Ligne verrouillée jusqu'à la fin de la transaction */
    public function lock(int $id): ?array
    {
        return $this->db->query('SELECT * FROM purchase_orders WHERE id = ? FOR UPDATE', [$id])->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function items(int $id): array
    {
        return $this->db->query(
            'SELECT pi.*, oi.specifications_snapshot,
                    (SELECT g.image_url FROM product_images g WHERE g.product_id = oi.product_id ORDER BY g.is_primary DESC, g.sort_order, g.id LIMIT 1) AS image_url
               FROM purchase_order_items pi LEFT JOIN order_items oi ON oi.id = pi.order_item_id
              WHERE pi.purchase_order_id = ? ORDER BY pi.id',
            [$id],
        )->getResultArray();
    }

    /**
     * Articles d'une commande avec la quantité déjà mise en achat.
     *
     * @param int $exceptId Achat en cours de modification, 0 sinon
     *
     * @return list<array<string, mixed>>
     */
    public function orderItems(int $orderId, int $supplierId, int $exceptId): array
    {
        return $this->db->query(
            "SELECT oi.id, oi.product_name_snapshot, oi.quantity, sp.id AS supplier_product_id,
                    (SELECT COALESCE(SUM(pi.quantity), 0) FROM purchase_order_items pi JOIN purchase_orders po ON po.id = pi.purchase_order_id
                      WHERE pi.order_item_id = oi.id AND po.status <> 'cancelled' AND po.id <> ?) AS purchased
               FROM order_items oi LEFT JOIN supplier_products sp ON sp.product_id = oi.product_id AND sp.supplier_id = ?
              WHERE oi.order_id = ?",
            [$exceptId, $supplierId, $orderId],
        )->getResultArray();
    }

    /** @param array<string, mixed> $data */
    public function draft(array $data): int
    {
        return $this->insertNumbered('purchase_order_number', 'ACH', $data);
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }

    /** @param list<array<string, mixed>> $items */
    public function replaceItems(int $id, array $items): void
    {
        $this->db->query('DELETE FROM purchase_order_items WHERE purchase_order_id = ?', [$id]);

        foreach ($items as $item) {
            $this->db->table('purchase_order_items')->insert(['purchase_order_id' => $id] + $item);
        }
    }

    public function addHistory(int $id, ?string $old, string $new, ?string $note, ?int $userId): void
    {
        $this->db->table('purchase_order_status_history')->insert([
            'purchase_order_id' => $id,
            'old_status'        => $old,
            'new_status'        => $new,
            'note'              => $note,
            'changed_by'        => $userId,
            'changed_at'        => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function history(int $id): array
    {
        return $this->db->query(
            'SELECT h.old_status, h.new_status, h.note, h.changed_by, h.changed_at, u.first_name, u.last_name
               FROM purchase_order_status_history h LEFT JOIN users u ON u.id = h.changed_by WHERE h.purchase_order_id = ? ORDER BY h.id',
            [$id],
        )->getResultArray();
    }

    /** Étape en cours quand la difficulté a été signalée. */
    public function stepBeforeIssue(int $id): ?string
    {
        return $this->db->query(
            "SELECT old_status FROM purchase_order_status_history WHERE purchase_order_id = ? AND new_status = 'issue' AND old_status <> 'issue' ORDER BY id DESC LIMIT 1",
            [$id],
        )->getRowArray()['old_status'] ?? null;
    }

    /** Toute la commande est achetée et toutes les marchandises sont prêtes. */
    public function isOrderReady(int $orderId): bool
    {
        $pending = $this->db->query(
            'SELECT 1 FROM purchase_orders WHERE order_id = ? AND status IN ' . self::ENGAGED . "
                AND status <> 'received' AND procurement_status NOT IN ('goods_ready', 'awaiting_shipment', 'shipped') LIMIT 1",
            [$orderId],
        )->getRowArray();

        $missing = $this->db->query(
            'SELECT 1 FROM order_items oi WHERE oi.order_id = ? AND oi.quantity >
                (SELECT COALESCE(SUM(pi.quantity), 0) FROM purchase_order_items pi JOIN purchase_orders po ON po.id = pi.purchase_order_id
                  WHERE pi.order_item_id = oi.id AND po.status IN ' . self::ENGAGED . ') LIMIT 1',
            [$orderId],
        )->getRowArray();

        return $pending === null && $missing === null;
    }

    /** @return list<array<string, mixed>> */
    public function disbursements(int $id): array
    {
        return $this->db->query(
            'SELECT d.*, u.first_name, u.last_name FROM supplier_disbursements d LEFT JOIN users u ON u.id = d.recorded_by WHERE d.purchase_order_id = ? ORDER BY d.id',
            [$id],
        )->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findDisbursement(int $id): ?array
    {
        return $this->db->query('SELECT * FROM supplier_disbursements WHERE id = ?', [$id])->getRowArray();
    }

    /** @param list<string> $statuses */
    public function disbursed(int $id, array $statuses): string
    {
        return $this->db->query('SELECT COALESCE(SUM(amount), 0) AS n FROM supplier_disbursements WHERE purchase_order_id = ? AND status IN ?', [$id, $statuses])->getRowArray()['n'];
    }

    /** @param array<string, mixed> $data */
    public function addDisbursement(array $data): int
    {
        $this->db->table('supplier_disbursements')->insert($data);

        return (int) $this->db->insertID();
    }

    /** @param array<string, mixed> $data */
    public function changeDisbursement(int $id, array $data): void
    {
        $this->db->table('supplier_disbursements')->where('id', $id)->update($data);
    }

    private function listing(): BaseBuilder
    {
        return $this->db->table('purchase_orders po')
            ->select('po.*, o.order_number, i.inquiry_number, s.name AS supplier_name, a.first_name AS partner_first_name, a.last_name AS partner_last_name')
            ->select("(SELECT COALESCE(SUM(d.amount), 0) FROM supplier_disbursements d WHERE d.purchase_order_id = po.id AND d.status = 'successful') AS disbursed", false)
            ->select('(SELECT x.description FROM purchase_order_items x WHERE x.purchase_order_id = po.id ORDER BY x.id LIMIT 1) AS first_item', false)
            ->join('orders o', 'o.id = po.order_id')
            ->join('customer_quotes q', 'q.id = o.quote_id', 'left')
            ->join('inquiries i', 'i.id = q.inquiry_id', 'left')
            ->join('suppliers s', 's.id = po.supplier_id')
            ->join('users a', 'a.id = po.assigned_to', 'left');
    }
}
