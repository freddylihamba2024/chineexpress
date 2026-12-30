<?php

namespace App\Modules\Products\Models;

use App\Models\BaseModel;

class VariantModel extends BaseModel
{
    private const TIERS = 'product_price_tiers';

    protected $table = 'product_variants';

    /** @return list<array<string, mixed>> */
    public function listOf(int $productId, bool $activeOnly): array
    {
        return $this->db->query(
            'SELECT * FROM product_variants WHERE product_id = ? AND (? = 0 OR is_active = 1) ORDER BY id',
            [$productId, $activeOnly ? 1 : 0],
        )->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findVariant(int $id): ?array
    {
        return $this->db->query('SELECT * FROM product_variants WHERE id = ?', [$id])->getRowArray();
    }

    public function skuTaken(string $sku, ?int $exceptId): bool
    {
        return $this->db->query('SELECT 1 FROM product_variants WHERE sku = ? AND id <> ?', [$sku, $exceptId ?? 0])->getRowArray() !== null;
    }

    /** @param array<string, mixed> $data attributes : tableau clé => valeur */
    public function add(array $data): int
    {
        return $this->insertRow(self::row($data));
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, self::row($data));
    }

    /**
     * Seules les variantes de ce produit sont modifiées.
     *
     * @param list<int> $ids
     */
    public function setImage(int $productId, array $ids, ?int $imageId): void
    {
        $this->db->query('UPDATE product_variants SET image_id = ? WHERE product_id = ? AND id IN ?', [$imageId, $productId, $ids]);
    }

    /** La table des prix dégressifs dépend d'une migration à approuver. */
    public function hasTierTable(): bool
    {
        return $this->db->tableExists(self::TIERS);
    }

    /**
     * @param list<int> $variantIds
     *
     * @return list<array<string, mixed>>
     */
    public function tiersOf(array $variantIds): array
    {
        if ($variantIds === [] || ! $this->hasTierTable()) {
            return [];
        }

        return $this->db->query('SELECT variant_id, min_quantity, unit_price FROM product_price_tiers WHERE variant_id IN ? ORDER BY variant_id, min_quantity', [$variantIds])->getResultArray();
    }

    /** @param list<array{min_quantity: int, unit_price: string}> $tiers */
    public function replaceTiers(int $variantId, array $tiers): void
    {
        $this->db->query('DELETE FROM product_price_tiers WHERE variant_id = ?', [$variantId]);

        foreach ($tiers as $tier) {
            $this->db->query('INSERT INTO product_price_tiers (variant_id, min_quantity, unit_price) VALUES (?, ?, ?)', [$variantId, $tier['min_quantity'], $tier['unit_price']]);
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private static function row(array $data): array
    {
        $data['attributes_json'] = self::json($data['attributes']);
        unset($data['attributes']);

        return $data;
    }
}
