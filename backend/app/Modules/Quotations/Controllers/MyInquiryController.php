<?php

namespace App\Modules\Quotations\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Authentication\Services\EmailService;
use App\Modules\Quotations\Enums\InquiryStatus;
use App\Modules\Quotations\Services\InquiryService;
use App\Modules\Quotations\Validation\InquiryRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class MyInquiryController extends ApiController
{
    #[OA\Get(path: '/me/inquiries', operationId: 'myInquiries', summary: 'Mes demandes de prix', tags: ['Demandes'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: InquiryStatus::class))]
    #[Reply('InquiryRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(InquiryService::create()->pageForCustomer($this->user()->id, $this->queryEnum('status', InquiryStatus::class), $page, $perPage));
    }

    #[OA\Post(path: '/me/inquiries', operationId: 'submitInquiry', summary: 'Demander un prix', tags: ['Demandes'])]
    #[Body(InquiryRules::SUBMIT, ['items' => InquiryRules::ITEM])]
    #[Reply('Inquiry', 201)]
    public function create(): ResponseInterface
    {
        EmailService::create()->assertContactVerified($this->user()->id);

        $data    = $this->validated(InquiryRules::SUBMIT, ['items' => InquiryRules::ITEM]);
        $service = InquiryService::create();
        $id      = $service->submit($this->user()->id, $data, $data['items']);

        return $this->respond($service->detailsForCustomer($id, $this->user()->id), 201);
    }

    #[OA\Get(path: '/me/inquiries/{id}', operationId: 'myInquiry', summary: "Détail d'une demande", tags: ['Demandes'])]
    #[Reply('Inquiry')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(InquiryService::create()->detailsForCustomer((int) $id, $this->user()->id));
    }

    #[OA\Post(path: '/me/inquiries/{id}/files', operationId: 'attachToInquiry', summary: 'Joindre une photo ou un document', tags: ['Demandes'])]
    #[Body(files: ['file'])]
    #[Reply('File', 201)]
    public function attach(string $id): ResponseInterface
    {
        return $this->respond(InquiryService::create()->attach((int) $id, $this->user()->id, $this->uploadedFile()), 201);
    }

    #[OA\Post(path: '/me/inquiries/{id}/cancel', operationId: 'cancelInquiry', summary: 'Annuler ma demande', tags: ['Demandes'])]
    #[Reply('Inquiry')]
    public function cancel(string $id): ResponseInterface
    {
        InquiryService::create()->cancelByCustomer((int) $id, $this->user()->id);

        return $this->show($id);
    }
}
