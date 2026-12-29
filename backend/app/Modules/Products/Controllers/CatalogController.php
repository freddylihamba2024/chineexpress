<?php

namespace App\Modules\Products\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Exceptions\ApiException;
use App\Modules\Products\Services\CatalogService;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class CatalogController extends ApiController
{
    #[OA\Get(path: '/catalog/products', operationId: 'searchCatalog', summary: 'Rechercher dans le catalogue. Les prix sont indicatifs', tags: ['Catalogue'])]
    #[OA\QueryParameter(name: 'search', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'category', description: 'Slug ; inclut les sous-catégories', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'price_min', schema: new OA\Schema(type: 'number'))]
    #[OA\QueryParameter(name: 'price_max', schema: new OA\Schema(type: 'number'))]
    #[OA\QueryParameter(name: 'moq_max', description: 'Produits commandables à partir de cette quantité ou moins', schema: new OA\Schema(type: 'integer'))]
    #[OA\QueryParameter(name: 'wholesale', description: '1 : produits avec un prix dégressif seulement', schema: new OA\Schema(type: 'integer', enum: [0, 1]))]
    #[OA\QueryParameter(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['newest', 'price_asc', 'price_desc', 'moq_asc', 'name']))]
    #[Reply('ProductCard', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(CatalogService::create()->page([
            'search'    => $this->queryString('search'),
            'category'  => $this->queryString('category'),
            'price_min' => $this->price('price_min'),
            'price_max' => $this->price('price_max'),
            'moq_max'   => $this->queryId('moq_max'),
            'wholesale' => $this->queryString('wholesale') === '1',
            'sort'      => $this->queryString('sort') ?? 'newest',
        ], $page, $perPage));
    }

    #[OA\Get(path: '/catalog/products/{slug}', operationId: 'getCatalogProduct', summary: "Détail d'un produit", tags: ['Catalogue'])]
    #[Reply('Product')]
    public function show(string $slug): ResponseInterface
    {
        return $this->respond(CatalogService::create()->product($slug));
    }

    private function price(string $name): ?string
    {
        $value = $this->queryString($name);

        if ($value !== null && preg_match('/^\d{1,14}(\.\d{1,2})?$/', $value) !== 1) {
            throw ApiException::validation([$name => 'Montant invalide.']);
        }

        return $value;
    }
}
