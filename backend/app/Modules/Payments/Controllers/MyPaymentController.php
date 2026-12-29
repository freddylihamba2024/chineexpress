<?php

namespace App\Modules\Payments\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Payments\Enums\PaymentState;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Payments\Validation\PaymentRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use App\OpenApi\Shape;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

#[Shape('PaymentInstruction', ['payment_method' => 'string', 'label' => 'string', 'details' => 'string'])]
final class MyPaymentController extends ApiController
{
    #[OA\Get(path: '/me/payment-instructions', operationId: 'paymentInstructions', summary: 'Où envoyer mon paiement', tags: ['Paiements'])]
    #[Reply('PaymentInstruction[]')]
    public function instructions(): ResponseInterface
    {
        return $this->respond(SettingService::create()->get(Setting::PaymentInstructions));
    }

    #[OA\Get(path: '/me/payments', operationId: 'myPayments', summary: 'Mes paiements', tags: ['Paiements'])]
    #[OA\QueryParameter(name: 'order_id', schema: new OA\Schema(type: 'integer'))]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: PaymentState::class))]
    #[Reply('PaymentRow', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(PaymentService::create()->pageForCustomer(
            $this->user()->id,
            $this->queryId('order_id'),
            $this->queryEnum('status', PaymentState::class),
            $page,
            $perPage,
        ));
    }

    #[OA\Get(path: '/me/payments/{id}', operationId: 'myPayment', summary: "Détail d'un paiement", tags: ['Paiements'])]
    #[Reply('Payment')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(PaymentService::create()->detailsForCustomer((int) $id, $this->user()->id));
    }

    #[OA\Post(path: '/me/orders/{id}/payments', operationId: 'declarePayment', summary: "Déclarer un paiement, vérifié ensuite par l'équipe", tags: ['Paiements'])]
    #[Body(PaymentRules::DECLARE, files: ['file?'])]
    #[Reply('Payment', 201)]
    public function create(string $id): ResponseInterface
    {
        $service   = PaymentService::create();
        $userId    = $this->user()->id;
        $paymentId = $service->declare((int) $id, $this->validated(PaymentRules::DECLARE), $this->optionalFile('file'), $userId, $userId);

        return $this->respond($service->detailsForCustomer($paymentId, $userId), 201);
    }

    #[OA\Post(path: '/me/payments/{id}/proof', operationId: 'attachPaymentProof', summary: 'Joindre une preuve de paiement', tags: ['Paiements'])]
    #[Body(files: ['file'])]
    #[Reply('File', 201)]
    public function attachProof(string $id): ResponseInterface
    {
        return $this->respond(PaymentService::create()->attachProof((int) $id, $this->uploadedFile(), $this->user()->id, $this->user()->id), 201);
    }

    #[OA\Post(path: '/me/payments/{id}/cancel', operationId: 'cancelPayment', summary: 'Retirer un paiement déclaré par erreur', tags: ['Paiements'])]
    #[Reply('Payment')]
    public function cancel(string $id): ResponseInterface
    {
        PaymentService::create()->cancelByCustomer((int) $id, $this->user()->id);

        return $this->show($id);
    }
}
