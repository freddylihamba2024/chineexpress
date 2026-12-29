<?php

namespace App\Modules\Categories\Models;

use App\Models\BaseModel;

class CategoryModel extends BaseModel
{
    protected $table = 'categories';

    /** @return list<array<string, mixed>> */
    public function tree(): array
    {
        return $this->db->query(
            "SELECT c.id, c.parent_id, c.name, c.slug, c.description, c.image_path, c.sort_order, c.status,
                    (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.publication_status = 'published' AND p.deleted_at IS NULL) AS product_count
               FROM categories c ORDER BY c.sort_order, c.name",
        )->getResultArray();
    }

    public function slugTaken(string $slug, ?int $exceptId): bool
    {
        return $this->db->query('SELECT 1 FROM categories WHERE slug = ? AND id <> ?', [$slug, $exceptId ?? 0])->getRowArray() !== null;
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

    public function isUsed(int $id): bool
    {
        return $this->db->query(
            'SELECT EXISTS (SELECT 1 FROM products WHERE category_id = ?) OR EXISTS (SELECT 1 FROM categories WHERE parent_id = ?) AS used',
            [$id, $id],
        )->getRowArray()['used'] === '1';
    }

    public function erase(int $id): void
    {
        $this->db->query('DELETE FROM categories WHERE id = ?', [$id]);
    }
}
