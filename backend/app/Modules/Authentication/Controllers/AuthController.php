<?php

namespace App\Modules\Authentication\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Exceptions\ApiException;
use App\Libraries\RateLimit;
use App\Modules\Authentication\DTO\IssuedSession;
use App\Modules\Authentication\Services\AuthService;
use App\Modules\Authentication\Services\PasswordService;
use App\Modules\Authentication\Services\SessionService;
use App\Modules\Authentication\Validation\AuthRules;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Auth;
use OpenApi\Attributes as OA;

#[OA\Schema(schema: 'User', properties: [
    new OA\Property(property: 'id', type: 'integer'),
    new OA\Property(property: 'first_name', type: 'string'),
    new OA\Property(property: 'last_name', type: 'string'),
    new OA\Property(property: 'email', type: 'string', nullable: true),
    new OA\Property(property: 'phone', type: 'string', example: '+243812345678'),
    new OA\Property(property: 'account_type', type: 'string', enum: ['individual', 'business', 'staff']),
    new OA\Property(property: 'status', type: 'string', enum: ['pending', 'active', 'suspended', 'closed']),
    new OA\Property(property: 'email_verified', type: 'boolean'),
    new OA\Property(property: 'phone_verified', type: 'boolean'),
    new OA\Property(property: 'roles', type: 'array', items: new OA\Items(type: 'string')),
    new OA\Property(property: 'last_login_at', type: 'string', nullable: true, description: 'UTC'),
    new OA\Property(property: 'created_at', type: 'string', description: 'UTC'),
], type: 'object')]
#[OA\Schema(schema: 'Me', type: 'object', allOf: [
    new OA\Schema(ref: '#/components/schemas/User'),
    new OA\Schema(properties: [
        new OA\Property(property: 'company_name', type: 'string', nullable: true),
        new OA\Property(property: 'needs_contact', type: 'boolean', description: 'E-mail ou téléphone à confirmer avant une demande de devis'),
        new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
    ], type: 'object'),
])]
#[OA\Schema(schema: 'Session', properties: [
    new OA\Property(property: 'data', properties: [
        new OA\Property(property: 'access_token', type: 'string'),
        new OA\Property(property: 'expires_in', type: 'integer', example: 900),
        new OA\Property(property: 'user', ref: '#/components/schemas/Me'),
    ], type: 'object'),
], type: 'object')]
#[OA\Response(response: 'Error', description: 'Erreur', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
final class AuthController extends ApiController
{
    #[OA\Post(path: '/auth/register', operationId: 'register', summary: 'Créer un compte client', tags: ['Authentification'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['account_type', 'first_name', 'last_name', 'phone', 'password'], properties: [
        new OA\Property(property: 'account_type', type: 'string', enum: ['individual', 'business']),
        new OA\Property(property: 'first_name', type: 'string'),
        new OA\Property(property: 'last_name', type: 'string'),
        new OA\Property(property: 'company_name', type: 'string', description: 'Obligatoire pour un compte professionnel'),
        new OA\Property(property: 'phone', type: 'string'),
        new OA\Property(property: 'email', type: 'string', nullable: true),
        new OA\Property(property: 'password', type: 'string', minLength: 8),
    ]))]
    #[OA\Response(response: 201, description: 'Compte créé et connecté', content: new OA\JsonContent(ref: '#/components/schemas/Session'))]
    #[OA\Response(ref: '#/components/responses/Error', response: 422)]
    public function register(): ResponseInterface
    {
        RateLimit::hit('register', $this->request->getIPAddress(), 10, 3600);

        return $this->respondWithSession(AuthService::create()->register($this->validated(AuthRules::REGISTER)), 201);
    }

    #[OA\Post(path: '/auth/login', operationId: 'login', summary: 'Se connecter par téléphone ou e-mail', tags: ['Authentification'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['identifier', 'password'], properties: [
        new OA\Property(property: 'identifier', type: 'string', example: '+243812345678'),
        new OA\Property(property: 'password', type: 'string'),
    ]))]
    #[OA\Response(response: 200, description: 'Connecté. Le refresh token est placé dans un cookie HttpOnly.', content: new OA\JsonContent(ref: '#/components/schemas/Session'))]
    #[OA\Response(ref: '#/components/responses/Error', response: 401)]
    #[OA\Response(ref: '#/components/responses/Error', response: 429)]
    public function login(): ResponseInterface
    {
        $data = $this->validated(AuthRules::LOGIN);
        $ip   = $this->request->getIPAddress();

        RateLimit::hit('login_ip', $ip, 30, 60);
        RateLimit::hit('login', $ip . mb_strtolower(trim($data['identifier'])), 5, 60);

        return $this->respondWithSession(AuthService::create()->login($data['identifier'], $data['password']));
    }

    #[OA\Post(path: '/auth/refresh', operationId: 'refresh', summary: 'Renouveler la session avec le cookie', tags: ['Authentification'])]
    #[OA\Parameter(name: 'X-Requested-With', in: 'header', required: true, schema: new OA\Schema(type: 'string', example: 'XMLHttpRequest'))]
    #[OA\Response(response: 200, description: 'Session renouvelée', content: new OA\JsonContent(ref: '#/components/schemas/Session'))]
    #[OA\Response(ref: '#/components/responses/Error', response: 401)]
    public function refresh(): ResponseInterface
    {
        $this->assertSentByApplication();
        RateLimit::hit('refresh', $this->request->getIPAddress(), 60, 60);

        return $this->respondWithSession(SessionService::create()->refresh($this->refreshCookie()));
    }

    #[OA\Post(path: '/auth/logout', operationId: 'logout', summary: 'Fermer la session de cet appareil', tags: ['Authentification'])]
    #[OA\Parameter(name: 'X-Requested-With', in: 'header', required: true, schema: new OA\Schema(type: 'string', example: 'XMLHttpRequest'))]
    #[OA\Response(response: 204, description: 'Déconnecté')]
    public function logout(): ResponseInterface
    {
        $this->assertSentByApplication();
        SessionService::create()->close($this->refreshCookie());
        $this->writeRefreshCookie('', -1);

        return $this->response->setStatusCode(204);
    }

    #[OA\Post(path: '/auth/password/forgot', operationId: 'forgotPassword', summary: 'Recevoir un code par e-mail', tags: ['Authentification'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['identifier'], properties: [new OA\Property(property: 'identifier', type: 'string')]))]
    #[OA\Response(response: 202, description: 'Réponse identique que le compte existe ou non')]
    public function forgotPassword(): ResponseInterface
    {
        RateLimit::hit('forgot', $this->request->getIPAddress(), 10, 900);
        PasswordService::create()->requestReset($this->validated(AuthRules::FORGOT)['identifier']);

        return $this->respond(['message' => 'Si un compte avec e-mail correspond, un code vient de lui être envoyé.'], 202);
    }

    #[OA\Post(path: '/auth/password/reset', operationId: 'resetPassword', summary: 'Choisir un mot de passe avec le code reçu', tags: ['Authentification'])]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(required: ['identifier', 'code', 'password'], properties: [
        new OA\Property(property: 'identifier', type: 'string'),
        new OA\Property(property: 'code', type: 'string', example: '012345'),
        new OA\Property(property: 'password', type: 'string', minLength: 8),
    ]))]
    #[OA\Response(response: 204, description: 'Mot de passe modifié, toutes les sessions sont fermées')]
    #[OA\Response(ref: '#/components/responses/Error', response: 422)]
    public function resetPassword(): ResponseInterface
    {
        RateLimit::hit('reset', $this->request->getIPAddress(), 20, 900);
        $data = $this->validated(AuthRules::RESET);
        PasswordService::create()->reset($data['identifier'], $data['code'], $data['password']);

        return $this->response->setStatusCode(204);
    }

    private function respondWithSession(IssuedSession $session, int $status = 200): ResponseInterface
    {
        $this->writeRefreshCookie($session->refreshToken, config(Auth::class)->refreshTtl);
        $this->response->setHeader('Cache-Control', 'no-store');

        return $this->respond([
            'access_token' => $session->accessToken,
            'expires_in'   => $session->expiresIn,
            'user'         => AuthService::create()->me($session->userId),
        ], $status);
    }

    /** Un formulaire d'un autre site ne peut pas envoyer cet en-tête : protège les routes à cookie. */
    private function assertSentByApplication(): void
    {
        if (! $this->request->isAJAX()) {
            throw ApiException::forbidden('En-tête X-Requested-With manquant.');
        }
    }

    private function refreshCookie(): string
    {
        $value = $this->request->getCookie(config(Auth::class)->cookieName);

        return is_string($value) ? $value : '';
    }

    private function writeRefreshCookie(string $value, int $ttl): void
    {
        $config = config(Auth::class);

        $this->response->setCookie(
            name: $config->cookieName,
            value: $value,
            expire: $ttl,
            path: $config->cookiePath,
            secure: ENVIRONMENT === 'production' || $config->cookieSameSite === 'None',
            httponly: true,
            samesite: $config->cookieSameSite,
        );
    }
}
