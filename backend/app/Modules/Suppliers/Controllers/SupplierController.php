<?php

namespace App\Modules\Suppliers\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Suppliers\Services\SupplierService;
use App\Modules\Suppliers\Validation\SupplierRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class SupplierController extends ApiController
{
    #[OA\Get(path: '/admin/suppliers', operationId: 'listSuppliers', summary: 'Fournisseurs', tags: ['Fournisseurs'])]
    #[OA\QueryParameter(name: 'search', description: 'Nom, ville ou produit', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'type', schema: new OA\Schema(type: 'string', enum: ['manufacturer', 'trading_company', 'wholesaler', 'other']))]
    #[OA\QueryParameter(name: 'verification', schema: new OA\Schema(type: 'string', enum: ['unverified', 'in_review', 'verified', 'rejected']))]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: ['active', 'inactive', 'blocked']))]
    #[Reply('SupplierRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(SupplierService::create()->page([
            'search'       => $this->queryString('search'),
            'type'         => $this->queryString('type'),
            'verification' => $this->queryString('verification'),
            'status'       => $this->queryString('status'),
        ], $page, $perPage));
    }

    #[OA\Get(path: '/admin/suppliers/{id}', operationId: 'getSupplier', summary: "Fiche d'un fournisseur", tags: ['Fournisseurs'])]
    #[Reply('Supplier')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(SupplierService::create()->details((int) $id));
    }

    #[OA\Post(path: '/admin/suppliers', operationId: 'addSupplier', summary: 'Ajouter un fournisseur', tags: ['Fournisseurs'])]
    #[Body(SupplierRules::SAVE, ['contacts?' => SupplierRules::CONTACT])]
    #[Reply('Supplier', 201)]
    public function create(): ResponseInterface
    {
        $service = SupplierService::create();

        return $this->respond($service->details($service->add($this->validated(SupplierRules::SAVE, ['contacts?' => SupplierRules::CONTACT]))), 201);
    }

    #[OA\Put(path: '/admin/suppliers/{id}', operationId: 'updateSupplier', summary: 'Modifier un fournisseur et ses contacts', tags: ['Fournisseurs'])]
    #[Body(SupplierRules::SAVE, ['contacts?' => SupplierRules::CONTACT])]
    #[Reply('Supplier')]
    public function update(string $id): ResponseInterface
    {
        SupplierService::create()->update((int) $id, $this->validated(SupplierRules::SAVE, ['contacts?' => SupplierRules::CONTACT]));

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/suppliers/{id}/status', operationId: 'changeSupplierStatus', summary: 'Activer, désactiver ou bloquer', tags: ['Fournisseurs'])]
    #[Body(SupplierRules::STATUS)]
    #[Reply('Supplier')]
    public function changeStatus(string $id): ResponseInterface
    {
        SupplierService::create()->changeStatus((int) $id, $this->validated(SupplierRules::STATUS)['status']);

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/suppliers/{id}/verification', operationId: 'verifySupplier', summary: 'Enregistrer le résultat de la vérification', tags: ['Fournisseurs'])]
    #[Body(SupplierRules::VERIFICATION)]
    #[Reply('Supplier')]
    public function verify(string $id): ResponseInterface
    {
        SupplierService::create()->changeVerification((int) $id, $this->validated(SupplierRules::VERIFICATION)['verification_status']);

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/suppliers/{id}/products/{productId}', operationId: 'linkSupplierProduct', summary: 'Associer un produit et ses conditions', tags: ['Fournisseurs'])]
    #[Body(SupplierRules::PRODUCT)]
    #[Reply('Supplier')]
    public function linkProduct(string $id, string $productId): ResponseInterface
    {
        SupplierService::create()->linkProduct((int) $id, (int) $productId, $this->validated(SupplierRules::PRODUCT));

        return $this->show($id);
    }

    #[OA\Get(path: '/partner/suppliers', operationId: 'searchSupplierOptions', summary: 'Choisir un fournisseur', tags: ['Partenaire Chine'])]
    #[OA\QueryParameter(name: 'search', schema: new OA\Schema(type: 'string'))]
    #[Reply('SupplierOption[]')]
    public function options(): ResponseInterface
    {
        return $this->respond(SupplierService::create()->options($this->queryString('search')));
    }

    #[OA\Post(path: '/partner/suppliers', operationId: 'proposeSupplier', summary: 'Signaler un nouveau fournisseur, à vérifier par la RDC', tags: ['Partenaire Chine'])]
    #[Body(SupplierRules::PROPOSE, ['contacts?' => SupplierRules::CONTACT])]
    #[Reply('Supplier', 201)]
    public function propose(): ResponseInterface
    {
        $service = SupplierService::create();

        return $this->respond($service->details($service->add($this->validated(SupplierRules::PROPOSE, ['contacts?' => SupplierRules::CONTACT]))), 201);
    }
}
