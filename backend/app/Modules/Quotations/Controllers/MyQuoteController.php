<?php

namespace App\Modules\Quotations\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Quotations\Enums\QuoteStatus;
use App\Modules\Quotations\Services\QuoteResponseService;
use App\Modules\Quotations\Validation\QuoteRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class MyQuoteController extends ApiController
{
    #[OA\Get(path: '/me/quotes', operationId: 'myQuotes', summary: 'Mes devis', tags: ['Devis'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: QuoteStatus::class))]
    #[OA\QueryParameter(name: 'inquiry_id', schema: new OA\Schema(type: 'integer'))]
    #[Reply('QuoteRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(QuoteResponseService::create()->page(
            $this->user()->id,
            $this->queryEnum('status', QuoteStatus::class),
            $this->queryId('inquiry_id'),
            $page,
            $perPage,
        ));
    }

    #[OA\Get(path: '/me/quotes/{id}', operationId: 'myQuote', summary: "Détail d'un devis", tags: ['Devis'])]
    #[Reply('Quote')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(QuoteResponseService::create()->details((int) $id, $this->user()->id));
    }

    #[OA\Post(path: '/me/quotes/{id}/accept', operationId: 'acceptQuote', summary: 'Accepter le devis et créer la commande', tags: ['Devis'])]
    #[Body(QuoteRules::ACCEPT)]
    #[Reply('Order', 201)]
    public function accept(string $id): ResponseInterface
    {
        $data    = $this->validated(QuoteRules::ACCEPT);
        $orderId = QuoteResponseService::create()->accept((int) $id, $this->user()->id, (int) $data['delivery_address_id'], $data['note']);

        return $this->respond(OrderService::create()->detailsForCustomer($orderId, $this->user()->id), 201);
    }

    #[OA\Post(path: '/me/quotes/{id}/reject', operationId: 'rejectQuote', summary: 'Refuser le devis ou demander une révision', tags: ['Devis'])]
    #[Body(QuoteRules::REJECT)]
    #[Reply('Quote')]
    public function reject(string $id): ResponseInterface
    {
        $data = $this->validated(QuoteRules::REJECT);
        QuoteResponseService::create()->reject((int) $id, $this->user()->id, $data['reason'], (bool) $data['wants_revision']);

        return $this->show($id);
    }
}
