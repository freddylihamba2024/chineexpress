<?php

namespace App\Modules\Authentication\Services;

use App\Exceptions\ApiException;
use App\Modules\Authentication\DTO\IssuedSession;
use App\Modules\Customers\Services\CustomerProfileService;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Services\AccountService;

final class AuthService
{
    public function __construct(
        private readonly AccountService $accounts,
        private readonly CustomerProfileService $profiles,
        private readonly SessionService $sessions,
    ) {
    }

    public static function create(): self
    {
        return new self(AccountService::create(), CustomerProfileService::create(), SessionService::create());
    }

    /** @param array<string, mixed> $data */
    public function register(array $data): IssuedSession
    {
        $company = trim((string) ($data['company_name'] ?? ''));

        if ($data['account_type'] === 'business' && $company === '') {
            throw ApiException::validation(['company_name' => "Indiquez le nom de l'entreprise."]);
        }

        $id = $this->accounts->atomic(function () use ($data, $company): int {
            $id = $this->accounts->open($data, [Role::Customer]);

            if ($data['account_type'] === 'business') {
                $this->profiles->openBusinessProfile($id, $company);
            }

            $this->accounts->recordLogin($id);

            return $id;
        });

        // Après l'enregistrement : l'envoi peut prendre quelques secondes.
        EmailService::create()->welcome($id);

        return $this->sessions->open($id);
    }

    public function login(string $identifier, string $password): IssuedSession
    {
        $account = $this->accounts->verifyCredentials($identifier, $password)
            ?? throw new ApiException(401, 'invalid_credentials', 'Identifiant ou mot de passe incorrect.');

        // Révélé seulement à qui connaît le mot de passe.
        if ($account['status'] !== 'active') {
            throw new ApiException(403, 'account_inactive', "Ce compte n'est pas actif. Contactez l'assistance.");
        }

        $this->accounts->recordLogin($account['id']);

        return $this->sessions->open($account['id']);
    }

    /** @return array<string, mixed> Profil de l'utilisateur connecté */
    public function me(int $userId): array
    {
        $access = $this->accounts->access($userId, '') ?? throw ApiException::unauthorized();

        $profile = $this->accounts->profile($userId);

        return $profile + [
            'needs_contact' => EmailService::needsContact($profile),
            'company_name' => $this->profiles->companyName($userId),
            'permissions'  => $access->permissions,
        ];
    }
}
