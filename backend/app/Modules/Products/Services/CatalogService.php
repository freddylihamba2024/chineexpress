<?php

namespace App\Modules\Products\Services;

use App\Exceptions\ApiException;
use App\Modules\Categories\Services\CategoryService;
use App\Modules\Products\DTO\ProductData;
use App\Modules\Products\Models\ProductImageModel;
use App\Modules\Products\Models\ProductModel;

/** Catalogue public : ni fournisseur, ni lien d'origine, ni prix d'achat. */
final class CatalogService
{
    public function __construct(
        private readonly ProductModel $products,
        private readonly ProductImageModel $images,
        private readonly VariantService $variants,
        private readonly CategoryService $categories,
    ) {
    }

    public static function create(): self
    {
        return new self(model(ProductModel::class), model(ProductImageModel::class), VariantService::create(), CategoryService::create());
    }

    /**
     * @param array{search: ?string, category: ?string, price_min: ?string, price_max: ?string, moq_max: ?int, wholesale: bool, sort: string} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function page(array $filters, int $page, int $perPage): array
    {
        $result = $this->products->pageOfCatalog(
            ['category_ids' => $filters['category'] === null ? null : $this->categories->branch($filters['category'])] + $filters,
            $page,
            $perPage,
        );
        $result['rows'] = array_map(ProductData::card(...), $result['rows']);

        return $result;
    }

    /** @return list<array{slug: string, updated_at: string}> */
    public function publishedPages(): array
    {
        return $this->products->publishedPages();
    }

    /** @return array<string, mixed> */
    public function product(string $slug): array
    {
        $id = $this->products->publishedIdBySlug($slug) ?? throw ApiException::notFound('Produit introuvable.');

        return ProductData::details(
            $this->products->findProduct($id),
            $this->images->listOf($id),
            $this->products->attributes($id),
            $this->variants->listFor($id, true),
        );
    }

    /**
     * Vérifie qu'un client peut demander ce produit dans cette quantité.
     *
     * @return array{product_id: int, variant_id: ?int, name: string, unit_price: ?string}
     */
    public function requestable(int $productId, ?int $variantId, int $quantity, string $field): array
    {
        $row = $this->products->findRequestable($productId, $variantId);

        if ($row === null || ($variantId !== null && $row['variant_id'] === null)) {
            throw ApiException::validation(["{$field}.product_id" => "Ce produit n'est plus disponible."]);
        }

        if ($variantId !== null && $quantity < (int) $row['minimum_order_quantity']) {
            throw ApiException::validation(["{$field}.quantity" => "Quantité minimale : {$row['minimum_order_quantity']}."]);
        }

        return [
            'product_id' => $productId,
            'variant_id' => $variantId,
            'name'       => $row['variant_name'] === null ? $row['name'] : "{$row['name']} — {$row['variant_name']}",
            'unit_price' => $variantId === null ? null : $this->variants->priceFor($productId, $variantId, $quantity),
        ];
    }
}
