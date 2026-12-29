<?php

namespace App\Modules\Procurement\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Libraries\Cast;
use App\Modules\Procurement\Enums\DisbursementStatus;
use App\Modules\Procurement\Enums\ProcurementStep;
use App\Modules\Procurement\Enums\PurchaseStatus;
use App\Modules\Procurement\Services\DisbursementService;
use App\Modules\Procurement\Services\PartnerPurchaseService;
use App\Modules\Procurement\Services\PurchaseService;
use App\Modules\Procurement\Validation\PurchaseRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class PurchaseController extends ApiController
{
    #[OA\Get(path: '/admin/purchases', operationId: 'listPurchases', summary: 'Achats auprès des fournisseurs', tags: ['Achats'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: PurchaseStatus::class))]
    #[OA\QueryParameter(name: 'step', schema: new OA\Schema(type: 'string', enum: ProcurementStep::class))]
    #[OA\QueryParameter(name: 'search', description: 'Référence, commande ou fournisseur', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'order_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\QueryParameter(name: 'supplier_id', schema: new OA\Schema(type: 'integer'))]
    #[Reply('PurchaseRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(PurchaseService::create()->page([
            'status'      => $this->queryEnum('status', PurchaseStatus::class),
            'step'        => $this->queryEnum('step', ProcurementStep::class),
            'search'      => $this->queryString('search'),
            'order_id'    => $this->queryId('order_id'),
            'supplier_id' => $this->queryId('supplier_id'),
        ], $page, $perPage));
    }

    #[OA\Get(path: '/admin/purchases/{id}', operationId: 'getPurchase', summary: "Détail d'un achat", tags: ['Achats'])]
    #[Reply('Purchase')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(PurchaseService::create()->details((int) $id));
    }

    #[OA\Post(path: '/admin/orders/{id}/purchases', operationId: 'draftPurchase', summary: 'Préparer un achat pour une commande', tags: ['Achats'])]
    #[Body(PurchaseRules::SAVE, ['items' => PurchaseRules::ITEM])]
    #[Reply('Purchase', 201)]
    public function create(string $id): ResponseInterface
    {
        $data    = $this->validated(PurchaseRules::SAVE, ['items' => PurchaseRules::ITEM]);
        $service = PurchaseService::create();

        return $this->respond($service->details($service->draft((int) $id, $data, $data['items'], $this->user()->id)), 201);
    }

    #[OA\Put(path: '/admin/purchases/{id}', operationId: 'updatePurchase', summary: 'Modifier un brouillon', tags: ['Achats'])]
    #[Body(PurchaseRules::SAVE, ['items' => PurchaseRules::ITEM])]
    #[Reply('Purchase')]
    public function update(string $id): ResponseInterface
    {
        $data = $this->validated(PurchaseRules::SAVE, ['items' => PurchaseRules::ITEM]);
        PurchaseService::create()->update((int) $id, $data, $data['items']);

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/purchases/{id}/assignment', operationId: 'assignPurchase', summary: 'Confier le suivi à un partenaire Chine', tags: ['Achats'])]
    #[Body(PurchaseRules::ASSIGN)]
    #[Reply('Purchase')]
    public function assign(string $id): ResponseInterface
    {
        PurchaseService::create()->assign((int) $id, Cast::int($this->validated(PurchaseRules::ASSIGN)['partner_id']));

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/purchases/{id}/status', operationId: 'changePurchaseStatus', summary: 'Soumettre, approuver, envoyer, réceptionner ou annuler', tags: ['Achats'])]
    #[Body(PurchaseRules::STATUS)]
    #[Reply('Purchase')]
    public function changeStatus(string $id): ResponseInterface
    {
        $data = $this->validated(PurchaseRules::STATUS);
        PurchaseService::create()->changeStatus((int) $id, PurchaseStatus::from($data['status']), $data['note'], $this->user());

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/purchases/{id}/step', operationId: 'changePurchaseStep', summary: "Avancer le suivi à la place du partenaire", tags: ['Achats'])]
    #[Body(PurchaseRules::STEP)]
    #[Reply('Purchase')]
    public function changeStep(string $id): ResponseInterface
    {
        $data = $this->validated(PurchaseRules::STEP);
        PartnerPurchaseService::create()->moveTo((int) $id, ProcurementStep::from($data['step']), $data, $this->user()->id, null);

        return $this->show($id);
    }

    #[OA\Post(path: '/admin/purchases/{id}/files', operationId: 'attachToPurchase', summary: 'Joindre un document, interne par défaut', tags: ['Achats'])]
    #[Body(PurchaseRules::FILE, files: ['file'])]
    #[Reply('File', 201)]
    public function attach(string $id): ResponseInterface
    {
        $visible = (bool) $this->validated(PurchaseRules::FILE)['visible_to_partner'];

        return $this->respond(PurchaseService::create()->attach((int) $id, $this->uploadedFile(), $visible, $this->user()->id), 201);
    }

    #[OA\Post(path: '/admin/purchases/{id}/disbursements', operationId: 'recordDisbursement', summary: 'Enregistrer un décaissement vers le fournisseur', tags: ['Achats'])]
    #[Body(PurchaseRules::DISBURSEMENT)]
    #[Reply('Purchase', 201)]
    public function disburse(string $id): ResponseInterface
    {
        DisbursementService::create()->record((int) $id, $this->validated(PurchaseRules::DISBURSEMENT), $this->user()->id);

        return $this->respond(PurchaseService::create()->details((int) $id), 201);
    }

    #[OA\Put(path: '/admin/disbursements/{id}/status', operationId: 'changeDisbursementStatus', summary: "Suivre l'exécution d'un décaissement", tags: ['Achats'])]
    #[Body(PurchaseRules::DISBURSEMENT_STATUS)]
    #[Reply('Purchase')]
    public function changeDisbursement(string $id): ResponseInterface
    {
        $data       = $this->validated(PurchaseRules::DISBURSEMENT_STATUS);
        $purchaseId = DisbursementService::create()->changeStatus((int) $id, DisbursementStatus::from($data['status']), Cast::text($data['transaction_reference']), $this->user()->id);

        return $this->respond(PurchaseService::create()->details($purchaseId));
    }

    #[OA\Post(path: '/admin/disbursements/{id}/files', operationId: 'attachToDisbursement', summary: 'Joindre la preuve du versement', tags: ['Achats'])]
    #[Body(files: ['file'])]
    #[Reply('File', 201)]
    public function attachToDisbursement(string $id): ResponseInterface
    {
        return $this->respond(DisbursementService::create()->attach((int) $id, $this->uploadedFile(), $this->user()->id), 201);
    }
}
