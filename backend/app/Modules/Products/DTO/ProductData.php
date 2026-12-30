<?php

namespace App\Modules\Products\DTO;

use App\Libraries\Cast;
use App\Libraries\Money;
use App\Modules\Products\Enums\ProductStatus;
use App\OpenApi\Shape;

#[Shape('ProductCategory', ['id' => 'int', 'name' => 'string', 'slug' => 'string'])]
#[Shape('ProductCard', [
    'id' => 'int', 'name' => 'string', 'slug' => 'string', 'short_description' => 'string?', 'brand' => 'string?', 'category' => 'ProductCategory?',
    'image_url' => 'string?', 'price_from' => 'money?', 'wholesale_price' => 'money?', 'currency_code' => 'string', 'minimum_order_quantity' => 'int?', 'available' => 'bool',
])]
#[Shape('ProductImage', ['id' => 'int', 'url' => 'string', 'alt_text' => 'string?', 'sort_order' => 'int', 'is_primary' => 'bool'])]
#[Shape('ProductAttribute', ['name' => 'string', 'value' => 'string'])]
#[Shape('PriceTier', ['min_quantity' => 'int', 'unit_price' => 'money'])]
#[Shape('ProductVariant', [
    'id' => 'int', 'name' => 'string', 'image_id' => 'int?', 'sku' => 'string?', 'attributes' => 'object?', 'indicative_price' => 'money?', 'currency_code' => 'string',
    'minimum_order_quantity' => 'int', 'weight_kg' => 'string?', 'is_active' => 'bool', 'price_tiers' => 'PriceTier[]',
])]
#[Shape('Product', [
    'id' => 'int', 'name' => 'string', 'slug' => 'string', 'short_description' => 'string?', 'description' => 'string?', 'brand' => 'string?',
    'category' => 'ProductCategory?', 'images' => 'ProductImage[]', 'attributes' => 'ProductAttribute[]', 'variants' => 'ProductVariant[]',
    'price_is_indicative' => 'bool', 'available' => 'bool',
])]
#[Shape('AdminProductRow', ['status' => ProductStatus::class, 'updated_at' => 'datetime'], extends: 'ProductCard')]
#[Shape('ProductSource', [
    'id' => 'int', 'platform' => 'string', 'source_url' => 'string', 'external_product_id' => 'string?', 'source_title' => 'string?', 'source_price' => 'money?',
    'source_currency' => 'string?', 'minimum_order_quantity' => 'int?', 'status' => 'string', 'created_at' => 'datetime',
])]
#[Shape('AdminProduct', [
    'sku' => 'string?', 'status' => ProductStatus::class, 'published_at' => 'datetime?', 'created_at' => 'datetime', 'updated_at' => 'datetime',
    'sources' => 'ProductSource[]', 'suppliers' => 'ProductSupplier[]',
], extends: 'Product')]
final class ProductData
{
    public const CURRENCY = 'USD';

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function card(array $row): array
    {
        return [
            'id'                     => (int) $row['id'],
            'name'                   => $row['name'],
            'slug'                   => $row['slug'],
            'short_description'      => $row['short_description'],
            'brand'                  => $row['brand'],
            'category'               => self::category($row),
            'image_url'              => $row['image_url'],
            'price_from'             => $row['price_from'],
            'wholesale_price'        => self::wholesalePrice($row),
            'currency_code'          => self::CURRENCY,
            'minimum_order_quantity' => Cast::int($row['minimum_order_quantity']),
            'available'              => (int) $row['variant_count'] > 0,
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function adminRow(array $row): array
    {
        return self::card($row) + ['status' => $row['publication_status'], 'updated_at' => $row['updated_at']];
    }

    /**
     * @param array<string, mixed>       $row
     * @param list<array<string, mixed>> $images
     * @param list<array<string, mixed>> $attributes
     * @param list<array<string, mixed>> $variants   Déjà convertis par variant()
     *
     * @return array<string, mixed>
     */
    public static function details(array $row, array $images, array $attributes, array $variants): array
    {
        return [
            'id'                  => (int) $row['id'],
            'name'                => $row['name'],
            'slug'                => $row['slug'],
            'short_description'   => $row['short_description'],
            'description'         => $row['description'],
            'brand'               => $row['brand'],
            'category'            => self::category($row),
            'images'              => array_map(self::image(...), $images),
            'attributes'          => $attributes,
            'variants'            => $variants,
            'price_is_indicative' => true,
            'available'           => in_array(true, array_column($variants, 'is_active'), true),
        ];
    }

    /**
     * @param array<string, mixed>       $row
     * @param list<array<string, mixed>> $tiers
     *
     * @return array<string, mixed>
     */
    public static function variant(array $row, array $tiers): array
    {
        return [
            'id'                     => (int) $row['id'],
            'name'                   => $row['variant_name'],
            'image_id'               => Cast::int($row['image_id'] ?? null),
            'sku'                    => $row['sku'],
            'attributes'             => Cast::json($row['attributes_json']),
            'indicative_price'       => $row['indicative_price'],
            'currency_code'          => $row['currency_code'] ?? self::CURRENCY,
            'minimum_order_quantity' => (int) $row['minimum_order_quantity'],
            'weight_kg'              => $row['weight_kg'],
            'is_active'              => (bool) $row['is_active'],
            'price_tiers'            => array_map(static fn (array $tier): array => ['min_quantity' => (int) $tier['min_quantity'], 'unit_price' => $tier['unit_price']], $tiers),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function source(array $row): array
    {
        return [
            'id'                     => (int) $row['id'],
            'platform'               => $row['platform'],
            'source_url'             => $row['source_url'],
            'external_product_id'    => $row['external_product_id'],
            'source_title'           => $row['source_title'],
            'source_price'           => $row['source_price'],
            'source_currency'        => $row['source_currency'],
            'minimum_order_quantity' => Cast::int($row['minimum_order_quantity']),
            'status'                 => $row['source_status'],
            'created_at'             => $row['created_at'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function image(array $row): array
    {
        return [
            'id'         => (int) $row['id'],
            'url'        => $row['image_url'],
            'alt_text'   => $row['alt_text'],
            'sort_order' => (int) $row['sort_order'],
            'is_primary' => (bool) $row['is_primary'],
        ];
    }

    /**
     * Meilleur prix par quantité, seulement s'il est plus bas que le prix affiché.
     *
     * @param array<string, mixed> $row
     */
    private static function wholesalePrice(array $row): ?string
    {
        $price = $row['wholesale_price'];

        return $price !== null && $row['price_from'] !== null && Money::compare($price, $row['price_from']) < 0 ? $price : null;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>|null
     */
    private static function category(array $row): ?array
    {
        return $row['category_id'] === null ? null : ['id' => (int) $row['category_id'], 'name' => $row['category_name'], 'slug' => $row['category_slug']];
    }
}
