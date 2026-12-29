<?php

namespace App\Modules\Users\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Users\Services\StaffService;
use App\Modules\Users\Validation\StaffRules;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'UserResponse', properties: [new OA\Property(property: 'data', ref: '#/components/schemas/User')], type: 'object')]
#[OA\Schema(schema: 'PageMeta', properties: [
    new OA\Property(property: 'page', type: 'integer'),
    new OA\Property(property: 'per_page', type: 'integer'),
    new OA\Property(property: 'total', type: 'integer'),
], type: 'object')]
final class StaffController extends ApiController
{
    #[OA\Get(path: '/admin/users', operationId: 'listStaff', summary: 'Utilisateurs internes', security: [['bearerAuth' => []]], tags: ['Utilisateurs'])]
    #[OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['pending', 'active', 'suspended', 'closed']))]
    #[OA\Parameter(name: 'role', in: 'query', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1))]
    #[OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 20, maximum: 100))]
    #[OA\Response(response: 200, description: 'Page de résultats', content: new OA\JsonContent(properties: [
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/User')),
        new OA\Property(property: 'meta', ref: '#/components/schemas/PageMeta'),
    ]))]
    #[OA\Response(ref: '#/components/responses/Error', response: 403)]
    public function index(): ResponseInterface
    {
        $paging = $this->pagination();
        $result = StaffService::create()->page(
            $this->queryString('search'),
            $this->queryString('status'),
            $this->queryString('role'),
            $paging['page'],
            $paging['per_page'],
        );

        return $this->respond($result['rows'], meta: $paging + ['total' => $result['total']]);
    }

    #[OA\Get(path: '/admin/staff-options', operationId: 'staffOptions', summary: 'Personnes à qui confier un dossier', security: [['bearerAuth' => []]], tags: ['Utilisateurs'])]
    #[OA\Parameter(name: 'permission', in: 'query', required: true, schema: new OA\Schema(type: 'string', enum: ['inquiries.update', 'supplier_quotes.create', 'purchases.update_assigned', 'support.reply']))]
    #[OA\Response(response: 200, description: 'Comptes actifs qui ont cette permission', content: new OA\JsonContent(properties: [
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(properties: [
            new OA\Property(property: 'id', type: 'integer'),
            new OA\Property(property: 'name', type: 'string'),
        ], type: 'object')),
    ]))]
    #[OA\Response(ref: '#/components/responses/Error', response: 403)]
    public function options(): ResponseInterface
    {
        return $this->respond(StaffService::create()->candidates($this->queryString('permission') ?? '', $this->user()));
    }

    #[OA\Post(path: '/admin/users', operationId: 'inviteStaff', summary: 'Inviter un utilisateur interne', security: [['bearerAuth' => []]], tags: ['Utilisateurs'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['first_name', 'last_name', 'phone', 'email', 'roles'], properties: [
        new OA\Property(property: 'first_name', type: 'string'),
        new OA\Property(property: 'last_name', type: 'string'),
        new OA\Property(property: 'phone', type: 'string'),
        new OA\Property(property: 'email', type: 'string'),
        new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string'), example: ['CHINA_PARTNER']),
    ]))]
    #[OA\Response(response: 201, description: 'Compte en attente, code envoyé par e-mail', content: new OA\JsonContent(ref: '#/components/schemas/UserResponse'))]
    #[OA\Response(ref: '#/components/responses/Error', response: 422)]
    public function create(): ResponseInterface
    {
        return $this->respond(StaffService::create()->invite($this->validated(StaffRules::INVITE), $this->user()), 201);
    }

    #[OA\Put(path: '/admin/users/{id}/status', operationId: 'changeStaffStatus', summary: 'Activer, suspendre ou fermer un compte', security: [['bearerAuth' => []]], tags: ['Utilisateurs'])]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['status'], properties: [
        new OA\Property(property: 'status', type: 'string', enum: ['active', 'suspended', 'closed']),
    ]))]
    #[OA\Response(response: 200, description: 'Compte modifié', content: new OA\JsonContent(ref: '#/components/schemas/UserResponse'))]
    #[OA\Response(ref: '#/components/responses/Error', response: 409)]
    public function changeStatus(string $id): ResponseInterface
    {
        return $this->respond(StaffService::create()->changeStatus((int) $id, $this->validated(StaffRules::STATUS)['status'], $this->user()));
    }

    #[OA\Put(path: '/admin/users/{id}/roles', operationId: 'changeStaffRoles', summary: "Remplacer les rôles d'un compte", security: [['bearerAuth' => []]], tags: ['Utilisateurs'])]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['roles'], properties: [
        new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string')),
    ]))]
    #[OA\Response(response: 200, description: 'Compte modifié', content: new OA\JsonContent(ref: '#/components/schemas/UserResponse'))]
    #[OA\Response(ref: '#/components/responses/Error', response: 403)]
    public function changeRoles(string $id): ResponseInterface
    {
        return $this->respond(StaffService::create()->changeRoles((int) $id, $this->validated(StaffRules::ROLES)['roles'], $this->user()));
    }
}
