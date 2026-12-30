<?php

namespace App\Modules\Products\Models;

use App\Models\BaseModel;

class ProductImageModel extends BaseModel
{
    protected $table = 'product_images';

    /** @return list<array<string, mixed>> */
    public function listOf(int $productId): array
    {
        return $this->db->query('SELECT id, image_url, alt_text, sort_order, is_primary FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order, id', [$productId])->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findImage(int $id): ?array
    {
        return $this->db->query('SELECT * FROM product_images WHERE id = ?', [$id])->getRowArray();
    }

    /** La première image devient l'image principale. */
    public function add(int $productId, string $url, ?string $altText): int
    {
        $this->db->query(
            'INSERT INTO product_images (product_id, image_url, alt_text, sort_order, is_primary)
             SELECT ?, ?, ?, COALESCE(MAX(sort_order), 0) + 1, COUNT(*) = 0 FROM product_images WHERE product_id = ?',
            [$productId, $url, $altText, $productId],
        );

        return (int) $this->db->insertID();
    }

    public function describe(int $id, ?string $altText, int $sortOrder): void
    {
        $this->db->query('UPDATE product_images SET alt_text = ?, sort_order = ? WHERE id = ?', [$altText, $sortOrder, $id]);
    }

    public function makePrimary(int $id, int $productId): void
    {
        $this->db->query('UPDATE product_images SET is_primary = (id = ?) WHERE product_id = ?', [$id, $productId]);
    }

    public function erase(int $id): void
    {
        $this->db->query('DELETE FROM product_images WHERE id = ?', [$id]);
    }
}
