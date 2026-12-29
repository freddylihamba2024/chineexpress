<?php

namespace App\Modules\Orders\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Orders\Services\OrderProgressService;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Orders\Validation\OrderRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class OrderController extends ApiController
{
    #[OA\Get(path: '/admin/orders', operationId: 'listOrders', summary: 'Commandes', tags: ['Commandes'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: OrderStatus::class))]
    #[OA\QueryParameter(name: 'payment_status', schema: new OA\Schema(type: 'string', enum: PaymentStatus::class))]
    #[OA\QueryParameter(name: 'search', description: 'Référence, client ou produit', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'customer_id', schema: new OA\Schema(type: 'integer'))]
    #[Reply('StaffOrderRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(OrderService::create()->pageForStaff([
            'status'         => $this->queryEnum('status', OrderStatus::class),
            'payment_status' => $this->queryEnum('payment_status', PaymentStatus::class),
            'search'         => $this->queryString('search'),
            'customer_id'    => $this->queryId('customer_id'),
        ], $page, $perPage));
    }

    #[OA\Get(path: '/admin/orders/{id}', operationId: 'getOrder', summary: "Détail d'une commande", tags: ['Commandes'])]
    #[Reply('StaffOrder')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(OrderService::create()->detailsForStaff((int) $id));
    }

    #[OA\Put(path: '/admin/orders/{id}', operationId: 'updateOrder', summary: "Note interne et adresse de livraison", tags: ['Commandes'])]
    #[Body(OrderRules::UPDATE)]
    #[Reply('StaffOrder')]
    public function update(string $id): ResponseInterface
    {
        OrderService::create()->update((int) $id, $this->validated(OrderRules::UPDATE));

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/orders/{id}/shipping', operationId: 'priceOrderShipping', summary: 'Fixer le prix du transport international', tags: ['Commandes'])]
    #[Body(OrderRules::SHIPPING)]
    #[Reply('StaffOrder')]
    public function setShipping(string $id): ResponseInterface
    {
        OrderService::create()->setShippingAmount((int) $id, (string) $this->validated(OrderRules::SHIPPING)['shipping_amount']);

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/orders/{id}/status', operationId: 'changeOrderStatus', summary: "Corriger l'étape ou mettre en pause", tags: ['Commandes'])]
    #[Body(OrderRules::STATUS)]
    #[Reply('StaffOrder')]
    public function changeStatus(string $id): ResponseInterface
    {
        $data = $this->validated(OrderRules::STATUS);
        OrderProgressService::create()->changeStatus((int) $id, OrderStatus::from($data['status']), $data['note'], $this->user()->can('orders.validate'));

        return $this->show($id);
    }

    #[OA\Post(path: '/admin/orders/{id}/resume', operationId: 'resumeOrder', summary: 'Reprendre une commande en pause', tags: ['Commandes'])]
    #[Body(OrderRules::RESUME)]
    #[Reply('StaffOrder')]
    public function resume(string $id): ResponseInterface
    {
        OrderProgressService::create()->resume((int) $id, $this->validated(OrderRules::RESUME)['note']);

        return $this->show($id);
    }

    #[OA\Post(path: '/admin/orders/{id}/cancel', operationId: 'cancelOrder', summary: 'Annuler une commande', tags: ['Commandes'])]
    #[Body(OrderRules::CANCEL)]
    #[Reply('StaffOrder')]
    public function cancel(string $id): ResponseInterface
    {
        OrderProgressService::create()->cancel((int) $id, $this->validated(OrderRules::CANCEL)['reason']);

        return $this->show($id);
    }
}
