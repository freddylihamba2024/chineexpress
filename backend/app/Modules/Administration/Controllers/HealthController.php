<?php

namespace App\Modules\Administration\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Administration\Models\DatabaseSchemaModel;
use App\Modules\Administration\Services\HealthService;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class HealthController extends ApiController
{
    #[OA\Get(path: '/health', operationId: 'getHealth', summary: "État de l'API et de la base", tags: ['Système'])]
    #[OA\Response(response: 200, description: 'Service opérationnel', content: new OA\JsonContent(properties: [
        new OA\Property(property: 'data', properties: [
            new OA\Property(property: 'status', type: 'string', enum: ['ok', 'degraded']),
            new OA\Property(property: 'database', type: 'string', enum: ['up', 'down']),
        ], type: 'object'),
    ]))]
    #[OA\Response(response: 503, description: 'Base de données indisponible (même structure)')]
    public function show(): ResponseInterface
    {
        $health = (new HealthService(model(DatabaseSchemaModel::class)))->status();

        return $this->respond($health, $health['status'] === 'ok' ? 200 : 503);
    }
}
