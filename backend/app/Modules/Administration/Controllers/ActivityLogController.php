<?php

namespace App\Modules\Administration\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Administration\Services\AuditService;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class ActivityLogController extends ApiController
{
    #[OA\Get(path: '/admin/activity-logs', operationId: 'listActivityLogs', summary: "Journal d'activité", security: [['bearerAuth' => []]], tags: ['Administration'])]
    #[OA\Parameter(name: 'action', in: 'query', schema: new OA\Schema(type: 'string', example: 'auth.login'))]
    #[OA\Parameter(name: 'entity_type', in: 'query', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'search', in: 'query', description: 'Personne, numéro de dossier ou valeur enregistrée', schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'user_id', in: 'query', schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1))]
    #[OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 20, maximum: 100))]
    #[OA\Response(response: 200, description: 'Page de résultats', content: new OA\JsonContent(properties: [
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
        new OA\Property(property: 'meta', ref: '#/components/schemas/PageMeta'),
    ]))]
    #[OA\Response(ref: '#/components/responses/Error', response: 403)]
    public function index(): ResponseInterface
    {
        $paging = $this->pagination();
        $userId = $this->queryString('user_id');
        $result = AuditService::create()->page(
            $this->queryString('action'),
            $this->queryString('entity_type'),
            $userId === null ? null : (int) $userId,
            $this->queryString('search'),
            $paging['page'],
            $paging['per_page'],
        );

        return $this->respond($result['rows'], meta: $paging + ['total' => $result['total']]);
    }
}
