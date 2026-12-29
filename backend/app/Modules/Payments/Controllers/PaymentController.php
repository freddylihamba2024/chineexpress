<?php

namespace App\Modules\Payments\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Libraries\Cast;
use App\Modules\Payments\Enums\PaymentPurpose;
use App\Modules\Payments\Enums\PaymentState;
use App\Modules\Payments\Enums\RefundStatus;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Payments\Services\RefundService;
use App\Modules\Payments\Validation\PaymentRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class PaymentController extends ApiController
{
    #[OA\Get(path: '/admin/payments', operationId: 'listPayments', summary: 'Paiements des clients', tags: ['Paiements'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: PaymentState::class))]
    #[OA\QueryParameter(name: 'purpose', schema: new OA\Schema(type: 'string', enum: PaymentPurpose::class))]
    #[OA\QueryParameter(name: 'search', description: 'Référence, commande ou client', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'order_id', schema: new OA\Schema(type: 'integer'))]
    #[Reply('StaffPaymentRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(PaymentService::create()->pageForStaff([
            'status'   => $this->queryEnum('status', PaymentState::class),
            'purpose'  => $this->queryEnum('purpose', PaymentPurpose::class),
            'search'   => $this->queryString('search'),
            'order_id' => $this->queryId('order_id'),
        ], $page, $perPage));
    }

    #[OA\Get(path: '/admin/payments/{id}', operationId: 'getPayment', summary: "Détail d'un paiement", tags: ['Paiements'])]
    #[Reply('StaffPayment')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(PaymentService::create()->detailsForStaff((int) $id));
    }

    #[OA\Post(path: '/admin/orders/{id}/payments', operationId: 'recordPayment', summary: 'Saisir un paiement reçu, à vérifier ensuite', tags: ['Paiements'])]
    #[Body(PaymentRules::DECLARE, files: ['file?'])]
    #[Reply('StaffPayment', 201)]
    public function create(string $id): ResponseInterface
    {
        $service   = PaymentService::create();
        $paymentId = $service->declare((int) $id, $this->validated(PaymentRules::DECLARE), $this->optionalFile('file'), $this->user()->id, null);

        return $this->respond($service->detailsForStaff($paymentId), 201);
    }

    #[OA\Post(path: '/admin/payments/{id}/files', operationId: 'attachToPayment', summary: 'Joindre un justificatif', tags: ['Paiements'])]
    #[Body(files: ['file'])]
    #[Reply('File', 201)]
    public function attach(string $id): ResponseInterface
    {
        return $this->respond(PaymentService::create()->attachProof((int) $id, $this->uploadedFile(), $this->user()->id, null), 201);
    }

    #[OA\Post(path: '/admin/payments/{id}/confirm', operationId: 'confirmPayment', summary: "Confirmer après avoir vérifié que l'argent est reçu", tags: ['Paiements'])]
    #[Reply('StaffPayment')]
    public function confirm(string $id): ResponseInterface
    {
        PaymentService::create()->confirm((int) $id, $this->user()->id);

        return $this->show($id);
    }

    #[OA\Post(path: '/admin/payments/{id}/reject', operationId: 'rejectPayment', summary: 'Rejeter un paiement', tags: ['Paiements'])]
    #[Body(PaymentRules::REJECT)]
    #[Reply('StaffPayment')]
    public function reject(string $id): ResponseInterface
    {
        PaymentService::create()->reject((int) $id, $this->user()->id, $this->validated(PaymentRules::REJECT)['reason']);

        return $this->show($id);
    }

    #[OA\Get(path: '/admin/refunds', operationId: 'listRefunds', summary: 'Remboursements', tags: ['Paiements'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: RefundStatus::class))]
    #[Reply('Refund', page: true)]
    public function refunds(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(RefundService::create()->page($this->queryEnum('status', RefundStatus::class), $page, $perPage));
    }

    #[OA\Post(path: '/admin/payments/{id}/refunds', operationId: 'requestRefund', summary: 'Demander un remboursement', tags: ['Paiements'])]
    #[Body(PaymentRules::REFUND)]
    #[Reply('Refund', 201)]
    public function requestRefund(string $id): ResponseInterface
    {
        $data     = $this->validated(PaymentRules::REFUND);
        $service  = RefundService::create();
        $refundId = $service->request((int) $id, (string) $data['amount'], $data['reason'], $this->user()->id);

        return $this->respond($service->details($refundId), 201);
    }

    #[OA\Put(path: '/admin/refunds/{id}/status', operationId: 'changeRefundStatus', summary: 'Approuver, rejeter ou marquer versé', tags: ['Paiements'])]
    #[Body(PaymentRules::REFUND_STATUS)]
    #[Reply('Refund')]
    public function changeRefundStatus(string $id): ResponseInterface
    {
        $data    = $this->validated(PaymentRules::REFUND_STATUS);
        $service = RefundService::create();
        $service->changeStatus((int) $id, RefundStatus::from($data['status']), Cast::text($data['external_reference']), $this->user()->id);

        return $this->respond($service->details((int) $id));
    }
}
