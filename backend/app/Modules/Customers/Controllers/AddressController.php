<?php

namespace App\Modules\Customers\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Customers\Services\AddressService;
use App\Modules\Customers\Services\CustomerProfileService;
use App\Modules\Customers\Validation\CustomerRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class AddressController extends ApiController
{
    #[OA\Get(path: '/me/addresses', operationId: 'listMyAddresses', summary: 'Mes adresses', tags: ['Mon compte'])]
    #[Reply('Address[]')]
    public function index(): ResponseInterface
    {
        return $this->respond(AddressService::create()->listFor($this->user()->id));
    }

    #[OA\Post(path: '/me/addresses', operationId: 'addMyAddress', summary: 'Ajouter une adresse', tags: ['Mon compte'])]
    #[Body(CustomerRules::ADDRESS)]
    #[Reply('Address', 201)]
    public function create(): ResponseInterface
    {
        return $this->respond(AddressService::create()->add($this->user()->id, $this->validated(CustomerRules::ADDRESS)), 201);
    }

    #[OA\Put(path: '/me/addresses/{id}', operationId: 'updateMyAddress', summary: "Modifier une adresse. L'identifiant change si une commande l'utilise déjà", tags: ['Mon compte'])]
    #[Body(CustomerRules::ADDRESS)]
    #[Reply('Address')]
    public function update(string $id): ResponseInterface
    {
        return $this->respond(AddressService::create()->update((int) $id, $this->user()->id, $this->validated(CustomerRules::ADDRESS)));
    }

    #[OA\Delete(path: '/me/addresses/{id}', operationId: 'removeMyAddress', summary: 'Retirer une adresse', tags: ['Mon compte'])]
    #[Reply]
    public function delete(string $id): ResponseInterface
    {
        AddressService::create()->remove((int) $id, $this->user()->id);

        return $this->noContent();
    }

    #[OA\Get(path: '/me/company', operationId: 'getMyCompany', summary: 'Mon entreprise', tags: ['Mon compte'])]
    #[Reply('Company')]
    public function company(): ResponseInterface
    {
        return $this->respond(CustomerProfileService::create()->company($this->user()->id));
    }

    #[OA\Put(path: '/me/company', operationId: 'updateMyCompany', summary: 'Modifier mon entreprise', tags: ['Mon compte'])]
    #[Body(CustomerRules::COMPANY)]
    #[Reply('Company')]
    public function updateCompany(): ResponseInterface
    {
        return $this->respond(CustomerProfileService::create()->updateCompany($this->user()->id, $this->validated(CustomerRules::COMPANY)));
    }
}
