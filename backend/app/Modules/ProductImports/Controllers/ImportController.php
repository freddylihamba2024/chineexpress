<?php

namespace App\Modules\ProductImports\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Modules\ProductImports\Enums\ImportStatus;
use App\Modules\ProductImports\Services\ImportService;
use App\Modules\ProductImports\Services\PricingService;
use App\Modules\ProductImports\Validation\ImportRules;
use App\Modules\Products\Services\ProductService;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class ImportController extends ApiController
{
    #[OA\Get(path: '/admin/imports', operationId: 'listImports', summary: 'Imports depuis Alibaba, 1688, AliExpress ou un autre site', tags: ['Imports'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: ImportStatus::class))]
    #[OA\QueryParameter(name: 'origin', schema: new OA\Schema(type: 'string', enum: ['extension', 'csv']))]
    #[OA\QueryParameter(name: 'search', description: 'Produit, lien ou personne', schema: new OA\Schema(type: 'string'))]
    #[Reply('ProductImport', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        $status = $this->queryEnum('status', ImportStatus::class);
        $origin = $this->queryString('origin');

        if ($origin !== null && ! in_array($origin, ['extension', 'csv'], true)) {
            throw ApiException::validation(['origin' => 'Valeur inconnue.']);
        }

        return $this->respondPage(ImportService::create()->page($status, $origin, $this->queryString('search'), $page, $perPage));
    }

    #[OA\Get(path: '/admin/imports/{id}', operationId: 'getImport', summary: "Détail d'un import", tags: ['Imports'])]
    #[Reply('ProductImport')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(ImportService::create()->details((int) $id));
    }

    #[OA\Post(path: '/admin/imports', operationId: 'submitImport', summary: 'Soumettre un lien', tags: ['Imports'])]
    #[Body(ImportRules::SUBMIT)]
    #[Reply('ProductImport', 201)]
    public function create(): ResponseInterface
    {
        return $this->respond(ImportService::create()->submit($this->validated(ImportRules::SUBMIT)['source_url'], $this->user()->id), 201);
    }

    #[OA\Post(path: '/admin/imports/capture', operationId: 'captureImport', summary: "Recevoir une page lue par l'extension du navigateur", tags: ['Imports'])]
    #[Body(ImportRules::CAPTURE, ImportRules::CAPTURE_LISTS)]
    #[Reply('ProductImport', 201)]
    public function capture(): ResponseInterface
    {
        return $this->respond(ImportService::create()->capture($this->validated(ImportRules::CAPTURE, ImportRules::CAPTURE_LISTS), $this->user()->id), 201);
    }

    #[OA\Post(path: '/admin/imports/prices', operationId: 'suggestImportPrices', summary: 'Calculer les prix de vente proposés, sans rien enregistrer', tags: ['Imports'])]
    #[Body(ImportRules::MARGIN, ['tiers?' => ImportRules::TIER])]
    #[Reply('ImportPricing')]
    public function prices(): ResponseInterface
    {
        $data   = $this->validated(ImportRules::MARGIN, ['tiers?' => ImportRules::TIER]);
        $margin = $data['margin_percent'] === null ? null : (string) $data['margin_percent'];

        return $this->respond(PricingService::create()->suggest($data['tiers'], $margin, Cast::int($data['category_id'])));
    }

    #[OA\Post(path: '/admin/imports/{id}/confirm', operationId: 'confirmImport', summary: 'Créer le produit relu, en brouillon ou publié', tags: ['Imports'])]
    #[Body(ImportRules::CONFIRM, ImportRules::CONFIRM_LISTS)]
    #[Reply('AdminProduct', 201)]
    public function confirm(string $id): ResponseInterface
    {
        $productId = ImportService::create()->confirm((int) $id, $this->validated(ImportRules::CONFIRM, ImportRules::CONFIRM_LISTS), $this->user());

        return $this->respond(ProductService::create()->details($productId, $this->user()), 201);
    }

    #[OA\Post(path: '/admin/imports/{id}/reject', operationId: 'rejectImport', summary: 'Abandonner un import', tags: ['Imports'])]
    #[Body(ImportRules::REJECT)]
    #[Reply('ProductImport')]
    public function reject(string $id): ResponseInterface
    {
        ImportService::create()->reject((int) $id, $this->validated(ImportRules::REJECT)['reason']);

        return $this->show($id);
    }
}
