<?php

namespace App\Modules\Products\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\CurrentUser;
use App\Libraries\FileStore;
use App\Libraries\Money;
use App\Libraries\Slug;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Administration\Services\ReferenceService;
use App\Modules\Categories\Services\CategoryService;
use App\Modules\Products\DTO\ProductData;
use App\Modules\Products\Enums\ProductStatus;
use App\Modules\Products\Models\ProductImageModel;
use App\Modules\Products\Models\ProductModel;
use App\Modules\Products\Models\ProductSourceModel;
use App\Modules\Suppliers\Services\SupplierService;
use CodeIgniter\HTTP\Files\UploadedFile;

/** Gestion des produits par l'équipe. */
final class ProductService
{
    public const MAX_IMAGES = 12;

    public function __construct(
        private readonly ProductModel $products,
        private readonly ProductImageModel $images,
        private readonly ProductSourceModel $sources,
        private readonly VariantService $variants,
        private readonly CategoryService $categories,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(
            model(ProductModel::class),
            model(ProductImageModel::class),
            model(ProductSourceModel::class),
            VariantService::create(),
            CategoryService::create(),
            AuditService::create(),
        );
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function page(?string $search, ?string $status, ?int $categoryId, int $page, int $perPage): array
    {
        $result         = $this->products->pageForTeam($search, $status, $categoryId, $page, $perPage);
        $result['rows'] = array_map(ProductData::adminRow(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed>|null Fiche sans fournisseur ni lien d'origine ; null si le produit est supprimé */
    public function sheet(int $id): ?array
    {
        $row = $this->products->findProduct($id);

        return $row === null ? null : ProductData::details($row, $this->images->listOf($id), $this->products->attributes($id), $this->variants->listFor($id)) + ['sku' => $row['sku']];
    }

    /** @return array<string, mixed> Les fournisseurs n'apparaissent qu'avec la permission correspondante */
    public function details(int $id, CurrentUser $user): array
    {
        $row = $this->find($id);

        return ProductData::details($row, $this->images->listOf($id), $this->products->attributes($id), $this->variants->listFor($id)) + [
            'sku'          => $row['sku'],
            'status'       => $row['publication_status'],
            'published_at' => $row['published_at'],
            'created_at'   => $row['created_at'],
            'updated_at'   => $row['updated_at'],
            'sources'      => $user->can('suppliers.view') ? array_map(ProductData::source(...), $this->sources->listOf($id)) : [],
            'suppliers'    => $user->can('suppliers.view') ? SupplierService::create()->suppliersOf($id) : [],
        ];
    }

    /** @param array<string, mixed> $data */
    public function add(array $data, int $actorId): int
    {
        $row = $this->row($data, null) + [
            'slug'       => Slug::unique($data['name'], 220, $this->products->slugTaken(...)),
            'created_by' => $actorId,
        ];

        return $this->products->atomic(function () use ($row): int {
            $id = $this->products->add($row);
            $this->audit->record('product.created', 'product', $id, null, ['name' => $row['name']]);

            return $id;
        });
    }

    /**
     * L'adresse publique (slug) ne change pas : les liens déjà partagés restent valables.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): void
    {
        $before = $this->find($id);
        $row    = $this->row($data, $id);

        $this->products->change($id, $row);
        $this->audit->record('product.updated', 'product', $id, array_intersect_key($before, $row), $row);
    }

    public function changeStatus(int $id, ProductStatus $status, CurrentUser $user): void
    {
        $row     = $this->find($id);
        $current = ProductStatus::from($row['publication_status']);

        if (! $current->canBecome($status)) {
            throw ApiException::conflict('Ce changement de statut est impossible.');
        }

        if ($status->needsValidation()) {
            $user->authorize('products.validate');
        }

        if ($status === ProductStatus::Published) {
            $this->assertPublishable($id, $row);
        }

        $this->products->changeStatus($id, $status->value);
        $this->audit->record('product.status_changed', 'product', $id, ['status' => $current->value], ['status' => $status->value]);
    }

    /** @param list<array{name: string, value: string}> $attributes */
    public function setAttributes(int $id, array $attributes): void
    {
        $this->find($id);

        $rows = array_map(static fn (array $attribute): array => [
            'code'  => Slug::unique($attribute['name'], 100, static fn (): bool => false),
            'name'  => trim($attribute['name']),
            'value' => trim($attribute['value']),
        ], $attributes);

        $this->products->atomic(function () use ($id, $rows): void {
            $this->products->replaceAttributes($id, $rows);
            $this->audit->record('product.attributes_changed', 'product', $id, null, ['attributes' => $rows]);
        });
    }

    /**
     * @param array<string, mixed>             $data
     * @param array<int, array<string, mixed>> $tiers Prix dégressifs, voir VariantService::setPriceTiers()
     *
     * @return int Variante créée
     */
    public function addVariant(int $id, array $data, array $tiers = []): int
    {
        $this->find($id);
        $variantId = $this->variants->add($id, $data);

        if ($tiers !== []) {
            $this->variants->setPriceTiers($variantId, $tiers);
        }

        return $variantId;
    }

    /**
     * Photo montrée quand le client choisit l'une de ces variantes ; null la retire.
     *
     * @param list<int> $variantIds
     */
    public function setVariantImage(int $id, array $variantIds, ?int $imageId): void
    {
        $this->find($id);

        if ($imageId !== null && ! in_array($imageId, array_map(intval(...), array_column($this->images->listOf($id), 'id')), true)) {
            throw ApiException::validation(['image_id' => "Cette photo n'est pas celle du produit."]);
        }

        if (array_diff($variantIds, array_column($this->variants->listFor($id), 'id')) !== []) {
            throw ApiException::validation(['variants' => 'Variante introuvable pour ce produit.']);
        }

        $this->variants->setImage($id, $variantIds, $imageId);
    }

    public function addImage(int $id, UploadedFile $file, ?string $altText): void
    {
        $this->find($id);

        if (count($this->images->listOf($id)) >= self::MAX_IMAGES) {
            throw ApiException::conflict(self::MAX_IMAGES . ' images au plus par produit.');
        }

        $this->images->add($id, FileStore::savePublicImage($file, 'products'), Cast::text($altText));
    }

    /**
     * @param array<string, string> $urls Images déjà enregistrées par FileStore ; la première devient la principale
     *
     * @return array<string, int> Identifiants, avec les mêmes clés
     */
    public function attachImages(int $id, array $urls, ?string $altText): array
    {
        return array_map(fn (string $url): int => $this->images->add($id, $url, $altText), $urls);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return int Produit de l'image
     */
    public function updateImage(int $imageId, array $data): int
    {
        $image     = $this->images->findImage($imageId) ?? throw ApiException::notFound('Image introuvable.');
        $productId = (int) $image['product_id'];

        $this->images->describe($imageId, $data['alt_text'], Cast::int($data['sort_order']) ?? (int) $image['sort_order']);

        if ($data['is_primary']) {
            $this->images->makePrimary($imageId, $productId);
        }

        return $productId;
    }

    public function removeImage(int $imageId): void
    {
        $image = $this->images->findImage($imageId) ?? throw ApiException::notFound('Image introuvable.');

        $this->images->erase($imageId);
        FileStore::deletePublicImage($image['image_url']);
    }

    /** @param array<string, mixed> $data source_url, external_product_id, source_title, source_price, source_currency, minimum_order_quantity */
    public function addSource(int $id, array $data): void
    {
        $this->find($id);

        $this->sources->add([
            'product_id'             => $id,
            'platform_id'            => ReferenceService::create()->platformIdForUrl($data['source_url']),
            'source_url'             => $data['source_url'],
            'external_product_id'    => $data['external_product_id'],
            'source_title'           => $data['source_title'],
            'source_price'           => $data['source_price'] === null ? null : Money::of($data['source_price']),
            'source_currency'        => $data['source_price'] === null ? null : ($data['source_currency'] ?? 'CNY'),
            'minimum_order_quantity' => Cast::int($data['minimum_order_quantity']),
        ]);
        $this->audit->record('product.source_added', 'product', $id, null, ['source_url' => $data['source_url']]);
    }

    public function removeSource(int $id, int $sourceId): void
    {
        if (! $this->sources->removeFrom($id, $sourceId)) {
            throw ApiException::notFound('Source introuvable.');
        }

        $this->audit->record('product.source_removed', 'product', $id, ['source_id' => $sourceId]);
    }

    /** Produit déjà créé depuis cette page, reconnue à son numéro ou à son adresse. */
    public function idFromSource(int $platformId, ?string $externalId, string $url): ?int
    {
        return $this->sources->productIdFor($platformId, $externalId, $url);
    }

    public function assertExists(int $id): void
    {
        $this->find($id);
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->products->findProduct($id) ?? throw ApiException::notFound('Produit introuvable.');
    }

    /** @param array<string, mixed> $row */
    private function assertPublishable(int $id, array $row): void
    {
        $missing = array_keys(array_filter([
            'une catégorie'        => $row['category_id'] === null,
            'une description'      => Cast::text($row['short_description']) === null && Cast::text($row['description']) === null,
            'une image'            => $this->images->listOf($id) === [],
            'une variante active'  => $this->variants->listFor($id, true) === [],
        ]));

        if ($missing !== []) {
            throw ApiException::conflict('Avant de publier, ajoutez : ' . implode(', ', $missing) . '.');
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function row(array $data, ?int $id): array
    {
        $categoryId = Cast::int($data['category_id']);
        $sku        = Cast::text($data['sku']);

        if ($categoryId !== null && ! $this->categories->exists($categoryId)) {
            throw ApiException::validation(['category_id' => 'Catégorie introuvable.']);
        }

        if ($sku !== null && $this->products->skuTaken($sku, $id)) {
            throw ApiException::validation(['sku' => 'Cette référence est déjà utilisée.']);
        }

        return [
            'category_id'       => $categoryId,
            'sku'               => $sku,
            'name'              => trim($data['name']),
            'short_description' => $data['short_description'],
            'description'       => $data['description'],
            'brand'             => $data['brand'],
        ];
    }
}
