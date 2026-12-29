<?php

namespace App\Modules\Products\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

class ProductModel extends BaseModel
{
    private const CARD = 'p.id, p.name, p.slug, p.short_description, p.brand, p.publication_status, p.published_at, p.updated_at,
        c.id AS category_id, c.name AS category_name, c.slug AS category_slug, v.price_from, v.minimum_order_quantity, v.variant_count';

    private const IMAGE = '(SELECT i.image_url FROM product_images i WHERE i.product_id = p.id ORDER BY i.is_primary DESC, i.sort_order, i.id LIMIT 1) AS image_url';

    private const VARIANTS = '(SELECT product_id, MIN(indicative_price) AS price_from, MIN(minimum_order_quantity) AS minimum_order_quantity, COUNT(*) AS variant_count
                                 FROM product_variants WHERE is_active = 1 GROUP BY product_id) v';

    private const TIERS = 'SELECT %s FROM product_price_tiers t JOIN product_variants tv ON tv.id = t.variant_id WHERE tv.product_id = p.id AND tv.is_active = 1';

    protected $table = 'products';

    /**
     * @param array{search: ?string, category_ids: ?list<int>, price_min: ?string, price_max: ?string, moq_max: ?int, wholesale: bool, sort: string} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageOfCatalog(array $filters, int $page, int $perPage): array
    {
        $builder = $this->cards()->where('p.publication_status', 'published');

        if ($filters['search'] !== null) {
            $this->matching($builder, $filters['search']);
        }

        if ($filters['category_ids'] !== null) {
            $builder->whereIn('p.category_id', $filters['category_ids']);
        }

        if ($filters['price_min'] !== null) {
            $builder->where('v.price_from >=', $filters['price_min']);
        }

        if ($filters['price_max'] !== null) {
            $builder->where('v.price_from <=', $filters['price_max']);
        }

        if ($filters['moq_max'] !== null) {
            $builder->where('v.minimum_order_quantity <=', $filters['moq_max']);
        }

        if ($filters['wholesale']) {
            $builder->where($this->hasTierTable() ? 'EXISTS (' . sprintf(self::TIERS, '1') . ')' : '1 = 0', null, false);
        }

        match ($filters['sort']) {
            // Les produits sans prix passent toujours en dernier.
            'price_asc'  => $builder->orderBy('v.price_from IS NULL', '', false)->orderBy('v.price_from'),
            'price_desc' => $builder->orderBy('v.price_from', 'DESC'),
            'moq_asc'    => $builder->orderBy('v.minimum_order_quantity IS NULL', '', false)->orderBy('v.minimum_order_quantity'),
            'name'       => $builder->orderBy('p.name'),
            default      => $builder->orderBy('p.published_at', 'DESC'),
        };

        return $this->pageOf($builder->orderBy('p.id', 'DESC'), $page, $perPage);
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageForTeam(?string $search, ?string $status, ?int $categoryId, int $page, int $perPage): array
    {
        $builder = $this->cards();

        if ($search !== null) {
            $this->matching($builder, $search);
        }

        foreach (['p.publication_status' => $status, 'p.category_id' => $categoryId] as $column => $value) {
            if ($value !== null) {
                $builder->where($column, $value);
            }
        }

        return $this->pageOf($builder->orderBy('p.updated_at', 'DESC')->orderBy('p.id', 'DESC'), $page, $perPage);
    }

    /** @return array<string, mixed>|null */
    public function findProduct(int $id): ?array
    {
        return $this->db->query(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
               FROM products p LEFT JOIN categories c ON c.id = p.category_id
              WHERE p.id = ? AND p.deleted_at IS NULL',
            [$id],
        )->getRowArray();
    }

    public function publishedIdBySlug(string $slug): ?int
    {
        $row = $this->db->query("SELECT id FROM products WHERE slug = ? AND publication_status = 'published' AND deleted_at IS NULL", [$slug])->getRowArray();

        return $row === null ? null : (int) $row['id'];
    }

    /** @return list<array{slug: string, updated_at: string}> Limité : un sitemap accepte 50 000 adresses au plus */
    public function publishedPages(): array
    {
        return $this->db->query(
            "SELECT slug, updated_at FROM products WHERE publication_status = 'published' AND deleted_at IS NULL ORDER BY updated_at DESC LIMIT 45000",
        )->getResultArray();
    }

    /** Produit ou variante que le client peut demander. */
    public function findRequestable(int $productId, ?int $variantId): ?array
    {
        return $this->db->query(
            "SELECT p.id, p.name, v.id AS variant_id, v.variant_name, v.minimum_order_quantity
               FROM products p LEFT JOIN product_variants v ON v.product_id = p.id AND v.id = ? AND v.is_active = 1
              WHERE p.id = ? AND p.publication_status = 'published' AND p.deleted_at IS NULL",
            [$variantId, $productId],
        )->getRowArray();
    }

    public function slugTaken(string $slug): bool
    {
        return $this->db->query('SELECT 1 FROM products WHERE slug = ?', [$slug])->getRowArray() !== null;
    }

    public function skuTaken(string $sku, ?int $exceptId): bool
    {
        return $this->db->query('SELECT 1 FROM products WHERE sku = ? AND id <> ?', [$sku, $exceptId ?? 0])->getRowArray() !== null;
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

    public function changeStatus(int $id, string $status): void
    {
        $this->db->query(
            "UPDATE products SET publication_status = ?, published_at = IF(? = 'published', COALESCE(published_at, UTC_TIMESTAMP()), published_at) WHERE id = ?",
            [$status, $status, $id],
        );
    }

    /** @return list<array{name: string, value: string}> */
    public function attributes(int $id): array
    {
        return $this->db->query(
            'SELECT a.name, v.value FROM product_attribute_values v JOIN product_attributes a ON a.id = v.attribute_id WHERE v.product_id = ? ORDER BY a.name, v.value',
            [$id],
        )->getResultArray();
    }

    /** @param list<array{code: string, name: string, value: string}> $attributes */
    public function replaceAttributes(int $id, array $attributes): void
    {
        $this->db->query('DELETE FROM product_attribute_values WHERE product_id = ?', [$id]);

        foreach ($attributes as $attribute) {
            $this->db->query('INSERT IGNORE INTO product_attributes (name, code) VALUES (?, ?)', [$attribute['name'], $attribute['code']]);
            $this->db->query(
                'INSERT IGNORE INTO product_attribute_values (product_id, attribute_id, value) SELECT ?, id, ? FROM product_attributes WHERE code = ?',
                [$id, $attribute['value'], $attribute['code']],
            );
        }
    }

    private function cards(): BaseBuilder
    {
        return $this->db->table('products p')
            ->select(self::CARD)
            ->select(self::IMAGE, false)
            ->select(($this->hasTierTable() ? '(' . sprintf(self::TIERS, 'MIN(t.unit_price)') . ')' : 'NULL') . ' AS wholesale_price', false)
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->join(self::VARIANTS, 'v.product_id = p.id', 'left', false)
            ->where('p.deleted_at', null);
    }

    /** La table des prix dégressifs dépend d'une migration à approuver. */
    private function hasTierTable(): bool
    {
        return $this->db->tableExists('product_price_tiers');
    }

    private function matching(BaseBuilder $builder, string $search): void
    {
        $builder->groupStart()
            ->like('p.name', $search)->orLike('p.brand', $search)->orLike('p.sku', $search)
            ->orLike('p.short_description', $search)->orLike('c.name', $search)
            ->groupEnd();
    }
}
