<?php

namespace App\Modules\Quotations\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Quotations\Enums\InquiryStatus;
use App\Modules\Quotations\Services\SourcingService;
use App\Modules\Quotations\Validation\InquiryRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

/** Dossiers confiés au partenaire Chine. */
final class PartnerInquiryController extends ApiController
{
    #[OA\Get(path: '/partner/inquiries', operationId: 'partnerInquiries', summary: 'Demandes qui me sont confiées', tags: ['Partenaire Chine'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: InquiryStatus::class))]
    #[OA\QueryParameter(name: 'search', description: 'Référence ou produit', schema: new OA\Schema(type: 'string'))]
    #[Reply('PartnerInquiryRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(SourcingService::create()->pageForPartner(
            $this->user()->id,
            $this->queryEnum('status', InquiryStatus::class),
            $this->queryString('search'),
            $page,
            $perPage,
        ));
    }

    #[OA\Get(path: '/partner/inquiries/{id}', operationId: 'partnerInquiry', summary: "Détail d'une demande confiée", tags: ['Partenaire Chine'])]
    #[Reply('PartnerInquiry')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(SourcingService::create()->detailsForPartner((int) $id, $this->user()->id));
    }

    #[OA\Post(path: '/partner/inquiries/{id}/supplier-quotes', operationId: 'proposeSupplierQuote', summary: 'Envoyer une proposition fournisseur', tags: ['Partenaire Chine'])]
    #[Body(InquiryRules::SUPPLIER_QUOTE)]
    #[Reply('SupplierQuote', 201)]
    public function propose(string $id): ResponseInterface
    {
        return $this->respond(SourcingService::create()->propose((int) $id, $this->validated(InquiryRules::SUPPLIER_QUOTE), $this->user()->id), 201);
    }

    #[OA\Post(path: '/partner/supplier-quotes/{id}/files', operationId: 'partnerAttachToSupplierQuote', summary: 'Joindre une photo ou un justificatif', tags: ['Partenaire Chine'])]
    #[Body(files: ['file'])]
    #[Reply('File', 201)]
    public function attach(string $id): ResponseInterface
    {
        return $this->respond(SourcingService::create()->attach((int) $id, $this->uploadedFile(), $this->user()->id, $this->user()->id), 201);
    }

    #[OA\Post(path: '/partner/inquiries/{id}/issues', operationId: 'reportInquiryIssue', summary: 'Signaler une difficulté', tags: ['Partenaire Chine'])]
    #[Body(InquiryRules::ISSUE)]
    #[Reply]
    public function reportIssue(string $id): ResponseInterface
    {
        SourcingService::create()->reportIssue((int) $id, $this->user()->id, $this->validated(InquiryRules::ISSUE)['message']);

        return $this->noContent();
    }
}
