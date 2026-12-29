<?php

namespace App\Modules\Procurement\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Procurement\Enums\ProcurementStep;
use App\Modules\Procurement\Services\PartnerPurchaseService;
use App\Modules\Procurement\Validation\PurchaseRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class PartnerPurchaseController extends ApiController
{
    #[OA\Get(path: '/partner/purchases', operationId: 'partnerPurchases', summary: 'Achats qui me sont confiés', tags: ['Partenaire Chine'])]
    #[OA\QueryParameter(name: 'step', schema: new OA\Schema(type: 'string', enum: ProcurementStep::class))]
    #[OA\QueryParameter(name: 'search', description: 'Référence ou fournisseur', schema: new OA\Schema(type: 'string'))]
    #[Reply('PartnerPurchaseRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(PartnerPurchaseService::create()->page(
            $this->user()->id,
            $this->queryEnum('step', ProcurementStep::class),
            $this->queryString('search'),
            $page,
            $perPage,
        ));
    }

    #[OA\Get(path: '/partner/purchases/{id}', operationId: 'partnerPurchase', summary: "Détail d'un achat confié", tags: ['Partenaire Chine'])]
    #[Reply('PartnerPurchase')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(PartnerPurchaseService::create()->details((int) $id, $this->user()->id));
    }

    #[OA\Put(path: '/partner/purchases/{id}/step', operationId: 'partnerMovePurchase', summary: "Passer à l'étape suivante ou signaler une difficulté", tags: ['Partenaire Chine'])]
    #[Body(PurchaseRules::STEP)]
    #[Reply('PartnerPurchase')]
    public function changeStep(string $id): ResponseInterface
    {
        $data = $this->validated(PurchaseRules::STEP);
        PartnerPurchaseService::create()->moveTo((int) $id, ProcurementStep::from($data['step']), $data, $this->user()->id, $this->user()->id);

        return $this->show($id);
    }

    #[OA\Post(path: '/partner/purchases/{id}/files', operationId: 'partnerAttachToPurchase', summary: 'Joindre une photo ou un justificatif', tags: ['Partenaire Chine'])]
    #[Body(files: ['file'])]
    #[Reply('File', 201)]
    public function attach(string $id): ResponseInterface
    {
        return $this->respond(PartnerPurchaseService::create()->attach((int) $id, $this->uploadedFile(), $this->user()->id), 201);
    }
}
