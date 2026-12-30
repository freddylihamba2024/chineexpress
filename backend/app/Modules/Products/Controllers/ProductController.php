<?php

namespace App\Modules\Products\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Libraries\Cast;
use App\Modules\Products\Enums\ProductStatus;
use App\Modules\Products\Services\ProductService;
use App\Modules\Products\Services\VariantService;
use App\Modules\Products\Validation\ProductRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class ProductController extends ApiController
{
    #[OA\Get(path: '/admin/products', operationId: 'listProducts', summary: 'Produits', tags: ['Produits'])]
    #[OA\QueryParameter(name: 'search', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: ProductStatus::class))]
    #[OA\QueryParameter(name: 'category_id', schema: new OA\Schema(type: 'integer'))]
    #[Reply('AdminProductRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(ProductService::create()->page(
            $this->queryString('search'),
            $this->queryEnum('status', ProductStatus::class),
            $this->queryId('category_id'),
            $page,
            $perPage,
        ));
    }

    #[OA\Get(path: '/admin/products/{id}', operationId: 'getProduct', summary: "Fiche complète d'un produit", tags: ['Produits'])]
    #[Reply('AdminProduct')]
    public function show(string $id): ResponseInterface
    {
        return $this->product((int) $id);
    }

    #[OA\Post(path: '/admin/products', operationId: 'addProduct', summary: 'Créer un produit, en brouillon', tags: ['Produits'])]
    #[Body(ProductRules::SAVE)]
    #[Reply('AdminProduct', 201)]
    public function create(): ResponseInterface
    {
        return $this->product(ProductService::create()->add($this->validated(ProductRules::SAVE), $this->user()->id), 201);
    }

    #[OA\Put(path: '/admin/products/{id}', operationId: 'updateProduct', summary: 'Modifier un produit', tags: ['Produits'])]
    #[Body(ProductRules::SAVE)]
    #[Reply('AdminProduct')]
    public function update(string $id): ResponseInterface
    {
        ProductService::create()->update((int) $id, $this->validated(ProductRules::SAVE));

        return $this->product((int) $id);
    }

    #[OA\Put(path: '/admin/products/{id}/status', operationId: 'changeProductStatus', summary: 'Proposer, publier, refuser ou archiver un produit', tags: ['Produits'])]
    #[Body(ProductRules::STATUS)]
    #[Reply('AdminProduct')]
    public function changeStatus(string $id): ResponseInterface
    {
        ProductService::create()->changeStatus((int) $id, ProductStatus::from($this->validated(ProductRules::STATUS)['status']), $this->user());

        return $this->product((int) $id);
    }

    #[OA\Put(path: '/admin/products/{id}/attributes', operationId: 'setProductAttributes', summary: 'Remplacer les caractéristiques', tags: ['Produits'])]
    #[Body(lists: ['attributes?' => ProductRules::ATTRIBUTE])]
    #[Reply('AdminProduct')]
    public function attributes(string $id): ResponseInterface
    {
        ProductService::create()->setAttributes((int) $id, $this->validated([], ['attributes?' => ProductRules::ATTRIBUTE])['attributes']);

        return $this->product((int) $id);
    }

    #[OA\Post(path: '/admin/products/{id}/variants', operationId: 'addVariant', summary: 'Ajouter une variante', tags: ['Produits'])]
    #[Body(ProductRules::VARIANT)]
    #[Reply('AdminProduct', 201)]
    public function addVariant(string $id): ResponseInterface
    {
        ProductService::create()->addVariant((int) $id, $this->validated(ProductRules::VARIANT));

        return $this->product((int) $id, 201);
    }

    #[OA\Put(path: '/admin/variants/{id}', operationId: 'updateVariant', summary: 'Modifier ou désactiver une variante', tags: ['Produits'])]
    #[Body(ProductRules::VARIANT)]
    #[Reply('AdminProduct')]
    public function updateVariant(string $id): ResponseInterface
    {
        return $this->product(VariantService::create()->update((int) $id, $this->validated(ProductRules::VARIANT)));
    }

    #[OA\Put(path: '/admin/products/{id}/variant-image', operationId: 'setVariantImage', summary: 'Choisir la photo de plusieurs variantes, ou la retirer', tags: ['Produits'])]
    #[Body(ProductRules::VARIANT_IMAGE, lists: ['variants' => ProductRules::VARIANT_ID])]
    #[Reply('AdminProduct')]
    public function variantImage(string $id): ResponseInterface
    {
        $data = $this->validated(ProductRules::VARIANT_IMAGE, ['variants' => ProductRules::VARIANT_ID]);
        ProductService::create()->setVariantImage((int) $id, array_map(intval(...), array_column($data['variants'], 'id')), Cast::int($data['image_id']));

        return $this->product((int) $id);
    }

    #[OA\Put(path: '/admin/variants/{id}/price-tiers', operationId: 'setPriceTiers', summary: 'Remplacer les prix dégressifs', tags: ['Produits'])]
    #[Body(lists: ['tiers?' => ProductRules::PRICE_TIER])]
    #[Reply('AdminProduct')]
    public function priceTiers(string $id): ResponseInterface
    {
        return $this->product(VariantService::create()->setPriceTiers((int) $id, $this->validated([], ['tiers?' => ProductRules::PRICE_TIER])['tiers']));
    }

    #[OA\Post(path: '/admin/products/{id}/images', operationId: 'addProductImage', summary: 'Ajouter une image', tags: ['Produits'])]
    #[Body(ProductRules::IMAGE_ALT, files: ['file'])]
    #[Reply('AdminProduct', 201)]
    public function addImage(string $id): ResponseInterface
    {
        ProductService::create()->addImage((int) $id, $this->uploadedFile(), $this->validated(ProductRules::IMAGE_ALT)['alt_text']);

        return $this->product((int) $id, 201);
    }

    #[OA\Put(path: '/admin/product-images/{id}', operationId: 'updateProductImage', summary: "Décrire, ordonner ou choisir l'image principale", tags: ['Produits'])]
    #[Body(ProductRules::IMAGE)]
    #[Reply('AdminProduct')]
    public function updateImage(string $id): ResponseInterface
    {
        return $this->product(ProductService::create()->updateImage((int) $id, $this->validated(ProductRules::IMAGE)));
    }

    #[OA\Delete(path: '/admin/product-images/{id}', operationId: 'removeProductImage', summary: 'Supprimer une image', tags: ['Produits'])]
    #[Reply]
    public function removeImage(string $id): ResponseInterface
    {
        ProductService::create()->removeImage((int) $id);

        return $this->noContent();
    }

    #[OA\Post(path: '/admin/products/{id}/sources', operationId: 'addProductSource', summary: "Ajouter un lien d'origine, invisible pour les clients", tags: ['Produits'])]
    #[Body(ProductRules::SOURCE)]
    #[Reply('AdminProduct', 201)]
    public function addSource(string $id): ResponseInterface
    {
        ProductService::create()->addSource((int) $id, $this->validated(ProductRules::SOURCE));

        return $this->product((int) $id, 201);
    }

    #[OA\Delete(path: '/admin/products/{id}/sources/{sourceId}', operationId: 'removeProductSource', summary: "Retirer un lien d'origine", tags: ['Produits'])]
    #[Reply]
    public function removeSource(string $id, string $sourceId): ResponseInterface
    {
        ProductService::create()->removeSource((int) $id, (int) $sourceId);

        return $this->noContent();
    }

    private function product(int $id, int $status = 200): ResponseInterface
    {
        return $this->respond(ProductService::create()->details($id, $this->user()), $status);
    }
}
