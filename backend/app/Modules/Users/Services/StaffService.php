<?php

namespace App\Modules\Users\Services;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Authentication\Services\PasswordService;
use App\Modules\Authentication\Services\SessionService;
use App\Modules\Users\DTO\UserData;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Models\UserModel;

/** Gestion des comptes internes, partenaire Chine compris. */
final class StaffService
{
    /** Permission demandée à la personne choisie => permission de celle qui confie le dossier. */
    private const CAN_ASSIGN = [
        'inquiries.update'          => 'inquiries.update',
        'supplier_quotes.create'    => 'inquiries.update',
        'purchases.update_assigned' => 'purchases.update',
        'support.reply'             => 'support.reply',
    ];

    public function __construct(
        private readonly UserModel $users,
        private readonly AccountService $accounts,
        private readonly SessionService $sessions,
        private readonly PasswordService $passwords,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(
            model(UserModel::class),
            AccountService::create(),
            SessionService::create(),
            PasswordService::create(),
            AuditService::create(),
        );
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function page(?string $search, ?string $status, ?string $role, int $page, int $perPage): array
    {
        $result         = $this->users->pageOfStaff($search, $status, $role, $page, $perPage);
        $result['rows'] = array_map(
            static fn (array $row): array => UserData::from($row, $row['role_codes'] === null ? [] : explode(',', $row['role_codes'])),
            $result['rows'],
        );

        return $result;
    }

    /**
     * La personne invitée choisit elle-même son mot de passe avec le code reçu par e-mail.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function invite(array $data, CurrentUser $actor): array
    {
        $roles = $this->grantableRoles($data['roles'], $actor);
        $id    = $this->accounts->open(['account_type' => 'staff', 'password' => null] + $data, $roles, $actor->id);

        $this->passwords->sendCode($this->accounts->profile($id));

        return $this->accounts->profile($id);
    }

    /**
     * Personnes à qui confier un dossier.
     *
     * @return list<array{id: int, name: string}>
     */
    public function candidates(string $permission, CurrentUser $actor): array
    {
        $actor->authorize(self::CAN_ASSIGN[$permission] ?? throw ApiException::validation(['permission' => 'Permission inconnue.']));

        return array_map(
            static fn (array $row): array => ['id' => (int) $row['id'], 'name' => trim("{$row['first_name']} {$row['last_name']}")],
            $this->users->staffWith($permission),
        );
    }

    /** @return array<string, mixed> */
    public function changeStatus(int $id, string $status, CurrentUser $actor): array
    {
        $target = $this->manageable($id, $actor);

        if ($target['status'] === 'pending' && $status === 'active') {
            throw ApiException::conflict("Ce compte sera actif quand la personne aura choisi son mot de passe.");
        }

        $this->users->atomic(function () use ($id, $status, $target): void {
            $this->users->changeStatus($id, $status);

            if ($status !== 'active') {
                $this->sessions->closeAll($id);
            }

            $this->audit->record('user.status_changed', 'user', $id, ['status' => $target['status']], ['status' => $status]);
        });

        return $this->accounts->profile($id);
    }

    /**
     * @param list<string> $codes
     *
     * @return array<string, mixed>
     */
    public function changeRoles(int $id, array $codes, CurrentUser $actor): array
    {
        $target = $this->manageable($id, $actor);
        $new    = array_column($this->grantableRoles($codes, $actor), 'value');

        $this->users->atomic(function () use ($id, $new, $target, $actor): void {
            $this->users->replaceRoles($id, $new, $actor->id);
            $this->audit->record('user.roles_changed', 'user', $id, ['roles' => $target['roles']], ['roles' => $new]);
        });

        return $this->accounts->profile($id);
    }

    /** @return array<string, mixed> */
    private function manageable(int $id, CurrentUser $actor): array
    {
        $target = $this->accounts->profile($id);

        if ($target['account_type'] !== 'staff') {
            throw ApiException::notFound('Utilisateur introuvable.');
        }

        // Garantit aussi qu'il reste toujours au moins un super administrateur.
        if ($id === $actor->id) {
            throw ApiException::conflict('Vous ne pouvez pas modifier vos propres droits.');
        }

        foreach ($target['roles'] as $code) {
            $this->assertCanManage(Role::from($code), $actor);
        }

        return $target;
    }

    /**
     * @param list<string> $codes
     *
     * @return list<Role>
     */
    private function grantableRoles(array $codes, CurrentUser $actor): array
    {
        $roles = [];

        foreach (array_unique($codes) as $code) {
            $role = Role::tryFrom($code);

            if ($role === null || ! $role->isStaff()) {
                throw ApiException::validation(['roles' => 'Rôle inconnu ou non attribuable.']);
            }

            $this->assertCanManage($role, $actor);
            $roles[] = $role;
        }

        return $roles;
    }

    private function assertCanManage(Role $role, CurrentUser $actor): void
    {
        if ($role->isProtected() && ! $actor->hasRole(Role::SuperAdmin->value)) {
            throw ApiException::forbidden('Seul un super administrateur peut gérer un administrateur.');
        }
    }
}
