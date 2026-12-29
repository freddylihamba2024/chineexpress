<?php

namespace App\Modules\Logistics\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Logistics\Enums\GroupStatus;
use App\Modules\Logistics\Services\GroupageService;
use App\Modules\Logistics\Validation\LogisticsRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class ShipmentGroupController extends ApiController
{
    #[OA\Get(path: '/admin/shipment-groups', operationId: 'listShipmentGroups', summary: 'Groupages', tags: ['Logistique'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: GroupStatus::class))]
    #[Reply('ShipmentGroupRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(GroupageService::create()->page($this->queryEnum('status', GroupStatus::class), $page, $perPage));
    }

    #[OA\Get(path: '/admin/shipment-groups/{id}', operationId: 'getShipmentGroup', summary: "Détail d'un groupage", tags: ['Logistique'])]
    #[Reply('ShipmentGroup')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(GroupageService::create()->details((int) $id));
    }

    #[OA\Post(path: '/admin/shipment-groups', operationId: 'openShipmentGroup', summary: 'Ouvrir un groupage', tags: ['Logistique'])]
    #[Body(LogisticsRules::GROUP)]
    #[Reply('ShipmentGroup', 201)]
    public function create(): ResponseInterface
    {
        $service = GroupageService::create();

        return $this->respond($service->details($service->open($this->validated(LogisticsRules::GROUP), $this->user()->id)), 201);
    }

    #[OA\Put(path: '/admin/shipment-groups/{id}', operationId: 'updateShipmentGroup', summary: 'Modifier un groupage ouvert', tags: ['Logistique'])]
    #[Body(LogisticsRules::GROUP)]
    #[Reply('ShipmentGroup')]
    public function update(string $id): ResponseInterface
    {
        GroupageService::create()->update((int) $id, $this->validated(LogisticsRules::GROUP));

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/shipment-groups/{id}/shipments/{shipmentId}', operationId: 'addToShipmentGroup', summary: 'Ajouter une expédition', tags: ['Logistique'])]
    #[Reply('ShipmentGroup')]
    public function addShipment(string $id, string $shipmentId): ResponseInterface
    {
        GroupageService::create()->addShipment((int) $id, (int) $shipmentId);

        return $this->show($id);
    }

    #[OA\Delete(path: '/admin/shipment-groups/{id}/shipments/{shipmentId}', operationId: 'removeFromShipmentGroup', summary: 'Retirer une expédition', tags: ['Logistique'])]
    #[Reply('ShipmentGroup')]
    public function removeShipment(string $id, string $shipmentId): ResponseInterface
    {
        GroupageService::create()->removeShipment((int) $id, (int) $shipmentId);

        return $this->show($id);
    }

    #[OA\Post(path: '/admin/shipment-groups/{id}/close', operationId: 'closeShipmentGroup', summary: 'Clôturer et répartir le coût', tags: ['Logistique'])]
    #[Body(LogisticsRules::GROUP_CLOSE)]
    #[Reply('ShipmentGroup')]
    public function close(string $id): ResponseInterface
    {
        GroupageService::create()->close((int) $id, (string) $this->validated(LogisticsRules::GROUP_CLOSE)['total_cost']);

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/shipment-groups/{id}/status', operationId: 'moveShipmentGroup', summary: 'Enregistrer le départ ou l’arrivée', tags: ['Logistique'])]
    #[Body(LogisticsRules::GROUP_STATUS)]
    #[Reply('ShipmentGroup')]
    public function move(string $id): ResponseInterface
    {
        $data = $this->validated(LogisticsRules::GROUP_STATUS);
        GroupageService::create()->move((int) $id, GroupStatus::from($data['status']), $data['location']);

        return $this->show($id);
    }

    #[OA\Post(path: '/admin/shipment-groups/{id}/cancel', operationId: 'cancelShipmentGroup', summary: 'Annuler un groupage ouvert', tags: ['Logistique'])]
    #[Reply('ShipmentGroup')]
    public function cancel(string $id): ResponseInterface
    {
        GroupageService::create()->cancel((int) $id);

        return $this->show($id);
    }
}
