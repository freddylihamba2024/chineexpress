<?php

namespace App\Modules\Orders\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Orders\Services\ProfitService;
use App\Modules\Orders\Validation\OrderRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class ProfitController extends ApiController
{
    #[OA\Get(path: '/admin/reports/profits', operationId: 'profitReport', summary: 'Gain réel des commandes terminées ou annulées, en USD', tags: ['Tableaux de bord'])]
    #[OA\QueryParameter(name: 'from', description: '30 derniers jours par défaut', schema: new OA\Schema(type: 'string', example: '2027-01-01'))]
    #[OA\QueryParameter(name: 'to', schema: new OA\Schema(type: 'string', example: '2027-01-31'))]
    #[Reply('ProfitReport')]
    public function report(): ResponseInterface
    {
        return $this->respond(ProfitService::create()->report($this->queryString('from'), $this->queryString('to')));
    }

    #[OA\Get(path: '/admin/orders/{id}/profit', operationId: 'orderProfit', summary: "Gain réel d'une commande, en USD", tags: ['Commandes'])]
    #[Reply('OrderProfit')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(ProfitService::create()->details((int) $id));
    }

    #[OA\Post(path: '/admin/orders/{id}/costs', operationId: 'addOrderCost', summary: 'Ajouter un coût, en USD', tags: ['Commandes'])]
    #[Body(OrderRules::COST)]
    #[Reply('OrderProfit')]
    public function addCost(string $id): ResponseInterface
    {
        ProfitService::create()->addCost((int) $id, $this->validated(OrderRules::COST), $this->user()->id);

        return $this->show($id);
    }

    #[OA\Delete(path: '/admin/orders/{id}/costs/{costId}', operationId: 'removeOrderCost', summary: 'Retirer un coût saisi par erreur', tags: ['Commandes'])]
    #[Reply('OrderProfit')]
    public function removeCost(string $id, string $costId): ResponseInterface
    {
        ProfitService::create()->removeCost((int) $id, (int) $costId);

        return $this->show($id);
    }
}
