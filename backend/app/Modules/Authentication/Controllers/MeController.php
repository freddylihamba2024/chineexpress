<?php

namespace App\Modules\Authentication\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Libraries\RateLimit;
use App\Modules\Authentication\Services\AuthService;
use App\Modules\Authentication\Services\EmailService;
use App\Modules\Authentication\Services\PasswordService;
use App\Modules\Authentication\Services\PhoneService;
use App\Modules\Authentication\Validation\AuthRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class MeController extends ApiController
{
    #[OA\Get(path: '/me', operationId: 'getMe', summary: 'Profil et permissions', security: [['bearerAuth' => []]], tags: ['Mon compte'])]
    #[OA\Response(response: 200, description: 'Profil', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Me')]))]
    #[OA\Response(ref: '#/components/responses/Error', response: 401)]
    public function show(): ResponseInterface
    {
        return $this->respond(AuthService::create()->me($this->user()->id));
    }

    #[OA\Put(path: '/me', operationId: 'updateMe', summary: 'Modifier son identité', security: [['bearerAuth' => []]], tags: ['Mon compte'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['first_name', 'last_name'], properties: [
        new OA\Property(property: 'first_name', type: 'string'),
        new OA\Property(property: 'last_name', type: 'string'),
        new OA\Property(property: 'email', type: 'string', nullable: true),
    ]))]
    #[OA\Response(response: 200, description: 'Profil', content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Me')]))]
    #[OA\Response(ref: '#/components/responses/Error', response: 422)]
    public function update(): ResponseInterface
    {
        EmailService::create()->updateIdentity($this->user()->id, $this->validated(AuthRules::PROFILE));

        return $this->show();
    }

    #[OA\Put(path: '/me/password', operationId: 'changePassword', summary: 'Changer de mot de passe et fermer les autres sessions', security: [['bearerAuth' => []]], tags: ['Mon compte'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['current_password', 'password'], properties: [
        new OA\Property(property: 'current_password', type: 'string'),
        new OA\Property(property: 'password', type: 'string', minLength: 8),
    ]))]
    #[OA\Response(response: 204, description: 'Mot de passe modifié')]
    #[OA\Response(ref: '#/components/responses/Error', response: 422)]
    public function changePassword(): ResponseInterface
    {
        RateLimit::hit('change_password', (string) $this->user()->id, 5, 300);
        $data = $this->validated(AuthRules::CHANGE_PASSWORD);
        PasswordService::create()->change($this->user(), $data['current_password'], $data['password']);

        return $this->response->setStatusCode(204);
    }

    #[OA\Post(path: '/me/email/code', operationId: 'sendEmailCode', summary: 'Recevoir un code de vérification par e-mail', tags: ['Mon compte'])]
    #[Reply]
    public function sendEmailCode(): ResponseInterface
    {
        EmailService::create()->sendCode($this->user()->id);

        return $this->noContent();
    }

    #[OA\Post(path: '/me/email/verify', operationId: 'verifyEmail', summary: 'Vérifier son e-mail avec le code reçu', tags: ['Mon compte'])]
    #[Body(AuthRules::CODE)]
    #[Reply('Me')]
    public function verifyEmail(): ResponseInterface
    {
        EmailService::create()->verify($this->user()->id, $this->validated(AuthRules::CODE)['code']);

        return $this->show();
    }

    #[OA\Post(path: '/me/phone/code', operationId: 'sendPhoneCode', summary: 'Recevoir un code de vérification sur WhatsApp', tags: ['Mon compte'])]
    #[Reply]
    public function sendPhoneCode(): ResponseInterface
    {
        PhoneService::create()->sendCode($this->user()->id);

        return $this->noContent();
    }

    #[OA\Post(path: '/me/phone/verify', operationId: 'verifyPhone', summary: 'Vérifier son numéro avec le code reçu', tags: ['Mon compte'])]
    #[Body(AuthRules::CODE)]
    #[Reply('Me')]
    public function verifyPhone(): ResponseInterface
    {
        PhoneService::create()->verify($this->user()->id, $this->validated(AuthRules::CODE)['code']);

        return $this->show();
    }
}
