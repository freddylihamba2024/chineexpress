<?php

namespace App\Modules\Quotations\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

class QuoteModel extends BaseModel
{
    protected $table = 'customer_quotes';

    /**
     * @param array{status?: ?string, search?: ?string, customer_id?: ?int, inquiry_id?: ?int} $filters Avec customer_id, les brouillons sont exclus
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageOfQuotes(array $filters, int $page, int $perPage): array
    {
        $builder = $this->listing();

        if (($filters['customer_id'] ?? null) !== null) {
            $builder->where('q.customer_id', $filters['customer_id'])->where('q.status <>', 'draft');
        }

        if (($filters['inquiry_id'] ?? null) !== null) {
            $builder->where('q.inquiry_id', $filters['inquiry_id']);
        }

        // Un devis dont la date est passée est expiré même si la tâche planifiée n'a pas encore tourné.
        match ($filters['status'] ?? null) {
            null      => null,
            'expired' => $builder->where("(q.status = 'expired' OR (q.status = 'sent' AND q.valid_until < UTC_TIMESTAMP()))", null, false),
            'sent'    => $builder->where('q.status', 'sent')->where('q.valid_until >= UTC_TIMESTAMP()', null, false),
            default   => $builder->where('q.status', $filters['status']),
        };

        if (($search = $filters['search'] ?? null) !== null) {
            $builder->groupStart()->like('q.quote_number', $search)->orLike('i.inquiry_number', $search)
                ->orLike('u.first_name', $search)->orLike('u.last_name', $search)->groupEnd();
        }

        return $this->pageOf($builder->orderBy('q.id', 'DESC'), $page, $perPage);
    }

    /** @return array<string, mixed>|null */
    public function findQuote(int $id): ?array
    {
        return $this->listing()->where('q.id', $id)->get()->getRowArray();
    }

    /** @return array<string, mixed>|null Ligne verrouillée jusqu'à la fin de la transaction */
    public function lock(int $id): ?array
    {
        return $this->db->query('SELECT * FROM customer_quotes WHERE id = ? FOR UPDATE', [$id])->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function items(int $id): array
    {
        return $this->db->query(
            'SELECT qi.*, it.variant_id, it.requested_specifications, it.requested_quantity, it.unit_price_snapshot, v.sku, s.name AS supplier_name, sq.unit_price AS supplier_unit_price, sq.currency_code AS supplier_currency
               FROM customer_quote_items qi
               LEFT JOIN inquiry_items it ON it.id = qi.inquiry_item_id
               LEFT JOIN product_variants v ON v.id = it.variant_id
               LEFT JOIN supplier_quotes sq ON sq.id = qi.supplier_quote_id
               LEFT JOIN suppliers s ON s.id = sq.supplier_id
              WHERE qi.quote_id = ? ORDER BY qi.id',
            [$id],
        )->getResultArray();
    }

    /** @param array<string, mixed> $data */
    public function draft(array $data): int
    {
        return $this->insertNumbered('quote_number', 'DEV', $data);
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }

    /** @param list<array<string, mixed>> $items */
    public function replaceItems(int $id, array $items): void
    {
        $this->db->query('DELETE FROM customer_quote_items WHERE quote_id = ?', [$id]);

        foreach ($items as $item) {
            $this->db->table('customer_quote_items')->insert(['quote_id' => $id] + $item);
        }
    }

    /** Un seul devis en cours par demande. */
    public function withdrawSent(int $inquiryId): void
    {
        $this->db->query("UPDATE customer_quotes SET status = 'withdrawn' WHERE inquiry_id = ? AND status = 'sent'", [$inquiryId]);
    }

    /** @return list<array<string, mixed>> Devis dont la date de validité est passée */
    public function overdue(): array
    {
        return $this->db->query("SELECT id, quote_number, customer_id FROM customer_quotes WHERE status = 'sent' AND valid_until < UTC_TIMESTAMP() ORDER BY id LIMIT 500")->getResultArray();
    }

    /**
     * Devis à rappeler. Un devis envoyé depuis moins longtemps que ce délai attend, pour ne pas suivre de trop près son envoi.
     *
     * @return list<array<string, mixed>>
     */
    public function expiringWithin(int $hours): array
    {
        return $this->db->query(
            "SELECT id, quote_number, customer_id, total_amount, currency_code, valid_until FROM customer_quotes
              WHERE status = 'sent' AND reminded_at IS NULL
                AND valid_until > UTC_TIMESTAMP() AND valid_until <= UTC_TIMESTAMP() + INTERVAL ? HOUR
                AND sent_at <= UTC_TIMESTAMP() - INTERVAL ? HOUR
              ORDER BY valid_until LIMIT 500",
            [$hours, $hours],
        )->getResultArray();
    }

    /** @return bool Faux si le client vient de répondre, ou si le rappel est déjà parti */
    public function markReminded(int $id): bool
    {
        $this->db->query("UPDATE customer_quotes SET reminded_at = UTC_TIMESTAMP() WHERE id = ? AND status = 'sent' AND reminded_at IS NULL", [$id]);

        return $this->db->affectedRows() === 1;
    }

    /** @return bool Faux si le client vient de répondre */
    public function expire(int $id): bool
    {
        $this->db->query("UPDATE customer_quotes SET status = 'expired' WHERE id = ? AND status = 'sent'", [$id]);

        return $this->db->affectedRows() === 1;
    }

    private function listing(): BaseBuilder
    {
        return $this->db->table('customer_quotes q')
            ->select('q.*, i.inquiry_number, i.title AS inquiry_title, i.destination_address_id, o.id AS order_id, u.first_name, u.last_name, c.first_name AS author_first_name, c.last_name AS author_last_name')
            ->join('inquiries i', 'i.id = q.inquiry_id')
            ->join('orders o', 'o.quote_id = q.id', 'left')
            ->join('users u', 'u.id = q.customer_id')
            ->join('users c', 'c.id = q.created_by', 'left');
    }
}
