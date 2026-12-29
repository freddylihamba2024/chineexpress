<?php

namespace App\Modules\Quotations\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

class InquiryModel extends BaseModel
{
    protected $table = 'inquiries';

    /**
     * @param array{status?: ?string, search?: ?string, customer_id?: ?int, assigned_to?: ?int, partner_id?: ?int} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageOfInquiries(array $filters, int $page, int $perPage): array
    {
        $builder = $this->listing();
        $columns = ['status' => 'i.status', 'customer_id' => 'i.customer_id', 'assigned_to' => 'i.assigned_to', 'partner_id' => 'i.sourcing_assigned_to'];

        foreach ($columns as $filter => $column) {
            if (($filters[$filter] ?? null) !== null) {
                $builder->where($column, $filters[$filter]);
            }
        }

        if (($search = $filters['search'] ?? null) !== null) {
            $builder->groupStart()->like('i.inquiry_number', $search)
                ->orWhere('EXISTS (SELECT 1 FROM inquiry_items x WHERE x.inquiry_id = i.id AND x.product_name_snapshot LIKE '
                    . $this->db->escape('%' . $this->db->escapeLikeString($search) . '%') . " ESCAPE '!')", null, false);

            // Le partenaire ne doit pas pouvoir deviner un nom de client par la recherche.
            if (($filters['partner_id'] ?? null) === null) {
                $builder->orLike('i.title', $search)->orLike('u.first_name', $search)->orLike('u.last_name', $search);
            }

            $builder->groupEnd();
        }

        return $this->pageOf($builder->orderBy('i.id', 'DESC'), $page, $perPage);
    }

    /** @return array<string, mixed>|null */
    public function findInquiry(int $id): ?array
    {
        return $this->listing()->where('i.id', $id)->get()->getRowArray();
    }

    /** @return array<string, mixed>|null Ligne verrouillée jusqu'à la fin de la transaction */
    public function lock(int $id): ?array
    {
        return $this->db->query('SELECT * FROM inquiries WHERE id = ? FOR UPDATE', [$id])->getRowArray();
    }

    /** @return list<array<string, mixed>> */
    public function items(int $id): array
    {
        return $this->db->query(
            'SELECT it.*, p.slug, (SELECT g.image_url FROM product_images g WHERE g.product_id = it.product_id ORDER BY g.is_primary DESC, g.sort_order, g.id LIMIT 1) AS image_url
               FROM inquiry_items it LEFT JOIN products p ON p.id = it.product_id
              WHERE it.inquiry_id = ? ORDER BY it.id',
            [$id],
        )->getResultArray();
    }

    /** Demande à laquelle appartient cet article. */
    public function idOfItem(int $itemId): ?int
    {
        $row = $this->db->query('SELECT inquiry_id FROM inquiry_items WHERE id = ?', [$itemId])->getRowArray();

        return $row === null ? null : (int) $row['inquiry_id'];
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    public function submit(array $data, array $items): int
    {
        $id = $this->insertNumbered('inquiry_number', 'DOS', $data);

        foreach ($items as $item) {
            $this->db->table('inquiry_items')->insert([
                'inquiry_id'               => $id,
                'requested_specifications' => self::json($item['requested_specifications']),
            ] + $item);
        }

        return $id;
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }

    private function listing(): BaseBuilder
    {
        return $this->db->table('inquiries i')
            ->select('i.*, u.first_name, u.last_name, a.first_name AS agent_first_name, a.last_name AS agent_last_name, s.first_name AS partner_first_name, s.last_name AS partner_last_name')
            ->select('(SELECT COUNT(*) FROM inquiry_items x WHERE x.inquiry_id = i.id) AS item_count', false)
            ->select('(SELECT x.product_name_snapshot FROM inquiry_items x WHERE x.inquiry_id = i.id ORDER BY x.id LIMIT 1) AS first_item', false)
            ->join('users u', 'u.id = i.customer_id')
            ->join('users a', 'a.id = i.assigned_to', 'left')
            ->join('users s', 's.id = i.sourcing_assigned_to', 'left');
    }
}
