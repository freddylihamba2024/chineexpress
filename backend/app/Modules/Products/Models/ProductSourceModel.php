<?php

namespace App\Modules\Products\Models;

use App\Models\BaseModel;

/** Origine des produits : information interne, jamais envoyée aux clients. */
class ProductSourceModel extends BaseModel
{
    protected $table = 'product_sources';

    /** @return list<array<string, mixed>> */
    public function listOf(int $productId): array
    {
        return $this->db->query(
            'SELECT s.*, e.name AS platform FROM product_sources s JOIN external_platforms e ON e.id = s.platform_id WHERE s.product_id = ? ORDER BY s.id',
            [$productId],
        )->getResultArray();
    }

    /** @param array<string, mixed> $data */
    public function add(array $data): int
    {
        return $this->insertRow($data);
    }

    public function removeFrom(int $productId, int $id): bool
    {
        $this->db->query('DELETE FROM product_sources WHERE id = ? AND product_id = ?', [$id, $productId]);

        return $this->db->affectedRows() === 1;
    }

    public function productIdFor(int $platformId, ?string $externalId, string $url): ?int
    {
        $row = $this->db->query(
            'SELECT s.product_id FROM product_sources s JOIN products p ON p.id = s.product_id
              WHERE s.platform_id = ? AND (s.external_product_id = ? OR s.source_url = ?) AND p.deleted_at IS NULL LIMIT 1',
            [$platformId, $externalId, $url],
        )->getRowArray();

        return $row === null ? null : (int) $row['product_id'];
    }
}
