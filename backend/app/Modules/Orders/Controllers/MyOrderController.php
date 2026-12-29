<?php

namespace App\Modules\Orders\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Orders\Services\OrderProgressService;
use App\Modules\Orders\Services\OrderService;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class MyOrderController extends ApiController
{
    #[OA\Get(path: '/me/orders', operationId: 'myOrders', summary: 'Mes commandes', tags: ['Commandes'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: OrderStatus::class))]
    #[OA\QueryParameter(name: 'payment_status', schema: new OA\Schema(type: 'string', enum: PaymentStatus::class))]
    #[Reply('OrderRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(OrderService::create()->pageForCustomer(
            $this->user()->id,
            $this->queryEnum('status', OrderStatus::class),
            $this->queryEnum('payment_status', PaymentStatus::class),
            $page,
            $perPage,
        ));
    }

    #[OA\Get(path: '/me/orders/{id}', operationId: 'myOrder', summary: "Détail d'une commande", tags: ['Commandes'])]
    #[Reply('Order')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(OrderService::create()->detailsForCustomer((int) $id, $this->user()->id));
    }

    #[OA\Post(path: '/me/orders/{id}/cancel', operationId: 'cancelMyOrder', summary: 'Annuler une commande non payée', tags: ['Commandes'])]
    #[Reply('Order')]
    public function cancel(string $id): ResponseInterface
    {
        OrderProgressService::create()->cancelByCustomer((int) $id, $this->user()->id);

        return $this->show($id);
    }
}
