<?php

namespace App\Modules\Customers\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Customers\Services\CustomerService;
use App\Modules\Customers\Validation\CustomerRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class CustomerController extends ApiController
{
    #[OA\Get(path: '/admin/customers', operationId: 'listCustomers', summary: 'Clients', tags: ['Clients'])]
    #[OA\QueryParameter(name: 'search', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'account_type', schema: new OA\Schema(type: 'string', enum: ['individual', 'business']))]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: ['pending', 'active', 'suspended', 'closed']))]
    #[Reply('CustomerSummary', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();
        $type                                     = $this->queryString('account_type');

        return $this->respondPage(CustomerService::create()->page(
            $this->queryString('search'),
            in_array($type, ['individual', 'business'], true) ? $type : null,
            $this->queryString('status'),
            $page,
            $perPage,
        ));
    }

    #[OA\Get(path: '/admin/customers/{id}', operationId: 'getCustomer', summary: "Fiche d'un client", tags: ['Clients'])]
    #[Reply('Customer')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(CustomerService::create()->details((int) $id));
    }

    #[OA\Put(path: '/admin/customers/{id}/status', operationId: 'changeCustomerStatus', summary: 'Activer, suspendre ou fermer un compte client', tags: ['Clients'])]
    #[Body(CustomerRules::STATUS)]
    #[Reply('Customer')]
    public function changeStatus(string $id): ResponseInterface
    {
        return $this->respond(CustomerService::create()->changeStatus((int) $id, $this->validated(CustomerRules::STATUS)['status']));
    }
}
