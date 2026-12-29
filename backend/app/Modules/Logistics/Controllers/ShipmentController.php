<?php

namespace App\Modules\Logistics\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Logistics\Enums\DeliveryStatus;
use App\Modules\Logistics\Enums\ShipmentStatus;
use App\Modules\Logistics\Services\DeliveryService;
use App\Modules\Logistics\Services\ShipmentService;
use App\Modules\Logistics\Validation\LogisticsRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class ShipmentController extends ApiController
{
    #[OA\Get(path: '/me/orders/{id}/shipments', operationId: 'myShipments', summary: 'Suivi des expéditions de ma commande', tags: ['Logistique'])]
    #[Reply('CustomerShipment[]')]
    public function mine(string $id): ResponseInterface
    {
        return $this->respond(ShipmentService::create()->listForCustomer((int) $id, $this->user()->id));
    }

    #[OA\Get(path: '/admin/shipments', operationId: 'listShipments', summary: 'Expéditions', tags: ['Logistique'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: ShipmentStatus::class))]
    #[OA\QueryParameter(name: 'transport_mode', schema: new OA\Schema(type: 'string', enum: ['air', 'sea', 'road', 'multimodal', 'other']))]
    #[OA\QueryParameter(name: 'search', description: 'Référence, numéro de suivi, commande ou client', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'order_id', schema: new OA\Schema(type: 'integer'))]
    #[Reply('StaffShipmentRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(ShipmentService::create()->page([
            'status'   => $this->queryEnum('status', ShipmentStatus::class),
            'mode'     => $this->queryString('transport_mode'),
            'search'   => $this->queryString('search'),
            'order_id' => $this->queryId('order_id'),
        ], $page, $perPage));
    }

    #[OA\Get(path: '/admin/shipments/{id}', operationId: 'getShipment', summary: "Détail d'une expédition", tags: ['Logistique'])]
    #[Reply('StaffShipment')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(ShipmentService::create()->details((int) $id));
    }

    #[OA\Post(path: '/admin/orders/{id}/shipments', operationId: 'openShipment', summary: 'Créer une expédition', tags: ['Logistique'])]
    #[Body(LogisticsRules::SHIPMENT, ['items' => LogisticsRules::SHIPMENT_ITEM])]
    #[Reply('StaffShipment', 201)]
    public function create(string $id): ResponseInterface
    {
        $data    = $this->validated(LogisticsRules::SHIPMENT, ['items' => LogisticsRules::SHIPMENT_ITEM]);
        $service = ShipmentService::create();

        return $this->respond($service->details($service->open((int) $id, $data, $data['items'])), 201);
    }

    #[OA\Put(path: '/admin/shipments/{id}', operationId: 'updateShipment', summary: 'Modifier une expédition ; les articles sont figés après le départ', tags: ['Logistique'])]
    #[Body(LogisticsRules::SHIPMENT, ['items' => LogisticsRules::SHIPMENT_ITEM])]
    #[Reply('StaffShipment')]
    public function update(string $id): ResponseInterface
    {
        $data = $this->validated(LogisticsRules::SHIPMENT, ['items' => LogisticsRules::SHIPMENT_ITEM]);
        ShipmentService::create()->update((int) $id, $data, $data['items']);

        return $this->show($id);
    }

    #[OA\Post(path: '/admin/shipments/{id}/events', operationId: 'trackShipment', summary: 'Ajouter un événement de suivi', tags: ['Logistique'])]
    #[Body(LogisticsRules::EVENT)]
    #[Reply('StaffShipment', 201)]
    public function track(string $id): ResponseInterface
    {
        $service = ShipmentService::create();
        $service->track((int) $id, $this->validated(LogisticsRules::EVENT), $this->user());

        return $this->respond($service->details((int) $id), 201);
    }

    #[OA\Post(path: '/admin/shipments/{id}/files', operationId: 'attachToShipment', summary: 'Joindre un document, interne par défaut', tags: ['Logistique'])]
    #[Body(LogisticsRules::FILE, files: ['file'])]
    #[Reply('File', 201)]
    public function attach(string $id): ResponseInterface
    {
        $visible = (bool) $this->validated(LogisticsRules::FILE)['visible_to_customer'];

        return $this->respond(ShipmentService::create()->attach((int) $id, $this->uploadedFile(), $visible, $this->user()->id), 201);
    }

    #[OA\Post(path: '/admin/shipments/{id}/deliveries', operationId: 'planDelivery', summary: 'Prévoir la livraison en RDC', tags: ['Logistique'])]
    #[Body(LogisticsRules::DELIVERY)]
    #[Reply('StaffShipment', 201)]
    public function planDelivery(string $id): ResponseInterface
    {
        DeliveryService::create()->plan((int) $id, $this->validated(LogisticsRules::DELIVERY));

        return $this->respond(ShipmentService::create()->details((int) $id), 201);
    }

    #[OA\Put(path: '/admin/deliveries/{id}/status', operationId: 'changeDeliveryStatus', summary: 'Planifier, sortir en livraison ou signaler un échec', tags: ['Logistique'])]
    #[Body(LogisticsRules::DELIVERY_STATUS)]
    #[Reply('StaffShipment')]
    public function changeDelivery(string $id): ResponseInterface
    {
        $data       = $this->validated(LogisticsRules::DELIVERY_STATUS);
        $shipmentId = DeliveryService::create()->changeStatus((int) $id, DeliveryStatus::from($data['status']), $data['scheduled_at'], $data['notes']);

        return $this->respond(ShipmentService::create()->details($shipmentId));
    }

    #[OA\Post(path: '/admin/deliveries/{id}/confirm', operationId: 'confirmDelivery', summary: 'Confirmer la remise au client', tags: ['Logistique'])]
    #[Body(LogisticsRules::CONFIRMATION, files: ['file?'])]
    #[Reply('StaffShipment')]
    public function confirmDelivery(string $id): ResponseInterface
    {
        $shipmentId = DeliveryService::create()->confirm((int) $id, $this->validated(LogisticsRules::CONFIRMATION), $this->optionalFile('file'), $this->user()->id);

        return $this->respond(ShipmentService::create()->details($shipmentId));
    }
}
