<?php

namespace App\Modules\Quotations\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Quotations\Enums\QuoteStatus;
use App\Modules\Quotations\Services\QuoteService;
use App\Modules\Quotations\Services\ServiceFeeService;
use App\Modules\Quotations\Validation\QuoteRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class QuoteController extends ApiController
{
    #[OA\Get(path: '/admin/quotes', operationId: 'listQuotes', summary: 'Devis', tags: ['Devis'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: QuoteStatus::class))]
    #[OA\QueryParameter(name: 'search', description: 'Référence ou client', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'inquiry_id', schema: new OA\Schema(type: 'integer'))]
    #[Reply('StaffQuoteRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(QuoteService::create()->page([
            'status'      => $this->queryEnum('status', QuoteStatus::class),
            'search'      => $this->queryString('search'),
            'customer_id' => null,
            'inquiry_id'  => $this->queryId('inquiry_id'),
        ], $page, $perPage));
    }

    #[OA\Get(path: '/admin/quotes/service-fee', operationId: 'getServiceFeeRule', summary: 'Règle des frais de service', tags: ['Devis'])]
    #[Reply('ServiceFeeRule')]
    public function serviceFee(): ResponseInterface
    {
        return $this->respond(ServiceFeeService::create()->rule());
    }

    #[OA\Get(path: '/admin/quotes/{id}', operationId: 'getQuote', summary: "Détail d'un devis, avec les coûts fournisseurs", tags: ['Devis'])]
    #[Reply('StaffQuote')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(QuoteService::create()->details((int) $id));
    }

    #[OA\Post(path: '/admin/quotes', operationId: 'draftQuote', summary: 'Préparer un devis', tags: ['Devis'])]
    #[Body(QuoteRules::DRAFT, ['items' => QuoteRules::ITEM])]
    #[Reply('StaffQuote', 201)]
    public function create(): ResponseInterface
    {
        $data    = $this->validated(QuoteRules::DRAFT, ['items' => QuoteRules::ITEM]);
        $service = QuoteService::create();
        $id      = $service->draft((int) $data['inquiry_id'], $data, $data['items'], $this->user()->id);

        return $this->respond($service->details($id), 201);
    }

    #[OA\Put(path: '/admin/quotes/{id}', operationId: 'updateQuote', summary: 'Modifier un brouillon', tags: ['Devis'])]
    #[Body(QuoteRules::SAVE, ['items' => QuoteRules::ITEM])]
    #[Reply('StaffQuote')]
    public function update(string $id): ResponseInterface
    {
        $data = $this->validated(QuoteRules::SAVE, ['items' => QuoteRules::ITEM]);
        QuoteService::create()->update((int) $id, $data, $data['items']);

        return $this->show($id);
    }

    #[OA\Post(path: '/admin/quotes/{id}/send', operationId: 'sendQuote', summary: 'Valider et envoyer au client ; une réduction ou une commande sous le minimum exige la permission quotes.discount', tags: ['Devis'])]
    #[Reply('StaffQuote')]
    public function send(string $id): ResponseInterface
    {
        QuoteService::create()->send((int) $id, $this->user()->can('quotes.discount'));

        return $this->show($id);
    }

    #[OA\Post(path: '/admin/quotes/{id}/withdraw', operationId: 'withdrawQuote', summary: 'Retirer un devis', tags: ['Devis'])]
    #[Reply('StaffQuote')]
    public function withdraw(string $id): ResponseInterface
    {
        QuoteService::create()->withdraw((int) $id);

        return $this->show($id);
    }
}
