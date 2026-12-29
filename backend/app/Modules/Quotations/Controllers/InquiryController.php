<?php

namespace App\Modules\Quotations\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Libraries\Cast;
use App\Modules\Quotations\Enums\InquiryStatus;
use App\Modules\Quotations\Enums\SupplierQuoteStatus;
use App\Modules\Quotations\Services\InquiryService;
use App\Modules\Quotations\Services\SourcingService;
use App\Modules\Quotations\Validation\InquiryRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class InquiryController extends ApiController
{
    #[OA\Get(path: '/admin/inquiries', operationId: 'listInquiries', summary: 'Demandes des clients', tags: ['Demandes'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: InquiryStatus::class))]
    #[OA\QueryParameter(name: 'search', description: 'Référence, produit ou client', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'customer_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\QueryParameter(name: 'assigned_to', schema: new OA\Schema(type: 'integer'))]
    #[Reply('StaffInquiryRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(InquiryService::create()->pageForStaff([
            'status'      => $this->queryEnum('status', InquiryStatus::class),
            'search'      => $this->queryString('search'),
            'customer_id' => $this->queryId('customer_id'),
            'assigned_to' => $this->queryId('assigned_to'),
        ], $page, $perPage));
    }

    #[OA\Get(path: '/admin/inquiries/{id}', operationId: 'getInquiry', summary: "Détail d'une demande", tags: ['Demandes'])]
    #[Reply('StaffInquiry')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(InquiryService::create()->detailsForStaff((int) $id, $this->user()));
    }

    #[OA\Put(path: '/admin/inquiries/{id}/assignment', operationId: 'assignInquiry', summary: 'Confier à un commercial et à un partenaire Chine', tags: ['Demandes'])]
    #[Body(InquiryRules::ASSIGN)]
    #[Reply('StaffInquiry')]
    public function assign(string $id): ResponseInterface
    {
        $data = $this->validated(InquiryRules::ASSIGN);
        InquiryService::create()->assign((int) $id, Cast::int($data['assigned_to']), Cast::int($data['partner_id']));

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/inquiries/{id}/status', operationId: 'changeInquiryStatus', summary: "Changer l'étape", tags: ['Demandes'])]
    #[Body(InquiryRules::STATUS)]
    #[Reply('StaffInquiry')]
    public function changeStatus(string $id): ResponseInterface
    {
        $data = $this->validated(InquiryRules::STATUS);
        InquiryService::create()->changeStatus((int) $id, InquiryStatus::from($data['status']), $data['reason']);

        return $this->show($id);
    }

    #[OA\Post(path: '/admin/inquiries/{id}/supplier-quotes', operationId: 'addSupplierQuote', summary: 'Saisir une proposition fournisseur', tags: ['Demandes'])]
    #[Body(InquiryRules::SUPPLIER_QUOTE)]
    #[Reply('SupplierQuote', 201)]
    public function addSupplierQuote(string $id): ResponseInterface
    {
        return $this->respond(SourcingService::create()->propose((int) $id, $this->validated(InquiryRules::SUPPLIER_QUOTE), null), 201);
    }

    #[OA\Put(path: '/admin/supplier-quotes/{id}/status', operationId: 'decideSupplierQuote', summary: 'Retenir ou écarter une proposition', tags: ['Demandes'])]
    #[Body(InquiryRules::SUPPLIER_QUOTE_STATUS)]
    #[Reply('SupplierQuote')]
    public function decide(string $id): ResponseInterface
    {
        return $this->respond(SourcingService::create()->decide((int) $id, SupplierQuoteStatus::from($this->validated(InquiryRules::SUPPLIER_QUOTE_STATUS)['status'])));
    }

    #[OA\Post(path: '/admin/supplier-quotes/{id}/files', operationId: 'attachToSupplierQuote', summary: 'Joindre un document à une proposition', tags: ['Demandes'])]
    #[Body(files: ['file'])]
    #[Reply('File', 201)]
    public function attach(string $id): ResponseInterface
    {
        return $this->respond(SourcingService::create()->attach((int) $id, $this->uploadedFile(), $this->user()->id, null), 201);
    }
}
