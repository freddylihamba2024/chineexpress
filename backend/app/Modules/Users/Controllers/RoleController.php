<?php

namespace App\Modules\Users\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Users\Services\RoleService;
use App\Modules\Users\Validation\StaffRules;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class RoleController extends ApiController
{
    #[OA\Get(path: '/admin/roles', operationId: 'listRoles', summary: 'Rôles internes et catalogue des permissions', security: [['bearerAuth' => []]], tags: ['Utilisateurs'])]
    #[OA\Response(response: 200, description: 'Rôles et permissions', content: new OA\JsonContent(properties: [
        new OA\Property(property: 'data', properties: [
            new OA\Property(property: 'roles', type: 'array', items: new OA\Items(properties: [
                new OA\Property(property: 'id', type: 'integer'),
                new OA\Property(property: 'code', type: 'string'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'description', type: 'string', nullable: true),
                new OA\Property(property: 'editable', type: 'boolean'),
                new OA\Property(property: 'member_count', description: 'Comptes actifs', type: 'integer'),
                new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
            ], type: 'object')),
            new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(properties: [
                new OA\Property(property: 'code', type: 'string'),
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'module', type: 'string'),
            ], type: 'object')),
        ], type: 'object'),
    ]))]
    #[OA\Response(ref: '#/components/responses/Error', response: 403)]
    public function index(): ResponseInterface
    {
        $service = RoleService::create();

        return $this->respond(['roles' => $service->all(), 'permissions' => $service->permissions()]);
    }

    #[OA\Put(path: '/admin/roles/{id}/permissions', operationId: 'changeRolePermissions', summary: "Remplacer les permissions d'un rôle", security: [['bearerAuth' => []]], tags: ['Utilisateurs'])]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['permissions'], properties: [
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
    ]))]
    #[OA\Response(response: 204, description: 'Permissions modifiées')]
    #[OA\Response(ref: '#/components/responses/Error', response: 403)]
    public function changePermissions(string $id): ResponseInterface
    {
        RoleService::create()->changePermissions((int) $id, $this->validated(StaffRules::PERMISSIONS)['permissions'], $this->user());

        return $this->response->setStatusCode(204);
    }
}
