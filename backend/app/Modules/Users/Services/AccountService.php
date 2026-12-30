<?php

namespace App\Modules\Users\Services;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Libraries\PhoneNumber;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Users\DTO\UserData;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Models\UserModel;

/** Règles communes à tous les comptes : identité, unicité, mot de passe. */
final class AccountService
{
    /** Empreinte d'un mot de passe aléatoire oublié : ne correspond à aucun compte. */
    private const UNKNOWN_ACCOUNT_HASH = '$2y$12$kG/RHXUXkQqAwF2yS/iR2eV1sH0YtfZ9l0luyLz0d1UG7XwWOjLB6';

    private const TAKEN = [
        'phone' => 'Ce numéro est déjà utilisé.',
        'email' => 'Cet e-mail est déjà utilisé.',
    ];

    public function __construct(private readonly UserModel $users, private readonly AuditService $audit)
    {
    }

    public static function create(): self
    {
        return new self(model(UserModel::class), AuditService::create());
    }

    /**
     * Regroupe la création d'un compte avec d'autres écritures.
     *
     * @template T
     *
     * @param callable(): T $operations
     *
     * @return T
     */
    public function atomic(callable $operations): mixed
    {
        return $this->users->atomic($operations);
    }

    /**
     * @param array<string, mixed> $data  first_name, last_name, phone, email, password (null : invitation), account_type
     * @param list<Role>           $roles
     */
    public function open(array $data, array $roles, ?int $createdBy = null): int
    {
        $phone = PhoneNumber::normalize($data['phone'])
            ?? throw ApiException::validation(['phone' => 'Numéro invalide. Exemple : +243 81 234 5678.']);
        $email = self::normalizeEmail($data['email'] ?? null);

        $this->assertAvailable($phone, $email);

        return $this->users->atomic(function () use ($data, $roles, $createdBy, $phone, $email): int {
            $id = $this->users->register([
                'first_name'    => trim($data['first_name']),
                'last_name'     => trim($data['last_name']),
                'phone'         => $phone,
                'email'         => $email,
                'password_hash' => self::hash($data['password'] ?? bin2hex(random_bytes(32))),
                'account_type'  => $data['account_type'],
                'status'        => isset($data['password']) ? 'active' : 'pending',
            ]);

            if ($id === null) {
                throw ApiException::conflict('Ce numéro ou cet e-mail vient d’être utilisé.');
            }

            $codes = array_column($roles, 'value');
            $this->users->replaceRoles($id, $codes, $createdBy);
            $this->audit->record('user.created', 'user', $id, null, ['account_type' => $data['account_type'], 'roles' => $codes], $createdBy ?? $id);

            return $id;
        });
    }

    /** @return array<string, mixed> */
    public function profile(int $id): array
    {
        $row = $this->users->findPublic($id) ?? throw ApiException::notFound('Utilisateur introuvable.');

        return UserData::from($row, $this->users->roleCodes($id));
    }

    /** Droits relus en base : une suspension ou un retrait de rôle s'applique immédiatement. */
    public function access(int $id, string $sessionId): ?CurrentUser
    {
        $row = $this->users->findPublic($id);

        if ($row === null || $row['status'] !== 'active') {
            return null;
        }

        return new CurrentUser($id, $this->users->roleCodes($id), $this->users->permissionCodes($id), $sessionId);
    }

    /** @param array<string, mixed> $data first_name, last_name, email */
    public function updateIdentity(int $id, array $data): void
    {
        $before = $this->profile($id);
        $email  = self::normalizeEmail($data['email'] ?? null);

        $this->assertAvailable(null, $email, $id);

        $this->users->atomic(function () use ($id, $data, $email, $before): void {
            if (! $this->users->changeIdentity($id, trim($data['first_name']), trim($data['last_name']), $email)) {
                throw ApiException::validation(['email' => self::TAKEN['email']]);
            }

            $keys = array_flip(['first_name', 'last_name', 'email']);
            $this->audit->record('user.updated', 'user', $id, array_intersect_key($before, $keys), array_intersect_key($this->profile($id), $keys));
        });
    }

    /** @return array{id: int, status: string}|null Null si les identifiants sont faux */
    public function verifyCredentials(string $identifier, string $password): ?array
    {
        $login = self::normalizeLogin($identifier);
        $row   = $login === null ? null : $this->users->findCredentials($login);

        // Même durée de calcul que le compte existe ou non.
        $hash = $row['password_hash'] ?? self::UNKNOWN_ACCOUNT_HASH;

        if (! password_verify($password, $hash) || $row === null) {
            return null;
        }

        if (password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12])) {
            $this->users->changePassword((int) $row['id'], self::hash($password));
        }

        return ['id' => (int) $row['id'], 'status' => $row['status']];
    }

    /** @return array<string, mixed>|null */
    public function findByLogin(string $identifier): ?array
    {
        $login = self::normalizeLogin($identifier);
        $row   = $login === null ? null : $this->users->findCredentials($login);

        return $row === null ? null : $this->profile((int) $row['id']);
    }

    public function recordLogin(int $id): void
    {
        $this->users->touchLogin($id);
        $this->audit->record('auth.login', 'user', $id, actorId: $id);
    }

    public function assertPassword(int $id, string $password): void
    {
        if (! password_verify($password, (string) $this->users->findPasswordHash($id))) {
            throw ApiException::validation(['current_password' => 'Mot de passe actuel incorrect.']);
        }
    }

    public function setPassword(int $id, string $password): void
    {
        $this->users->changePassword($id, self::hash($password));
        $this->audit->record('user.password_changed', 'user', $id, actorId: $id);
    }

    /** @return array<string, mixed> Compte client seulement */
    public function customerProfile(int $id): array
    {
        $profile = $this->profile($id);

        return $profile['account_type'] === 'staff' ? throw ApiException::notFound('Client introuvable.') : $profile;
    }

    /** Compte interne actif qui a cette permission, pour lui confier un dossier. */
    public function assertCanHandle(int $id, string $permission, string $field): void
    {
        if (! ($this->access($id, '')?->can($permission) ?? false)) {
            throw ApiException::validation([$field => "Ce compte n'existe pas, n'est pas actif ou n'a pas la permission nécessaire."]);
        }
    }

    public function changeStatus(int $id, string $status): void
    {
        $this->users->changeStatus($id, $status);
    }

    public function confirmPhone(int $id): void
    {
        $this->users->confirmPhone($id);
        $this->audit->record('user.phone_verified', 'user', $id, actorId: $id);
    }

    public function confirmEmail(int $id): void
    {
        $this->users->confirmByEmail($id);
        $this->audit->record('user.email_verified', 'user', $id, actorId: $id);
    }

    public function confirmByEmail(int $id): void
    {
        $this->users->confirmByEmail($id);
    }

    private function assertAvailable(?string $phone, ?string $email, ?int $exceptId = null): void
    {
        $taken = $this->users->takenFields($phone, $email, $exceptId);

        if ($taken !== []) {
            throw ApiException::validation(array_intersect_key(self::TAKEN, array_flip($taken)));
        }
    }

    private static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    private static function normalizeEmail(?string $email): ?string
    {
        $email = mb_strtolower(trim((string) $email));

        return $email === '' ? null : $email;
    }

    private static function normalizeLogin(string $identifier): ?string
    {
        return str_contains($identifier, '@') ? self::normalizeEmail($identifier) : PhoneNumber::normalize($identifier);
    }
}
