<?php

namespace App\Modules\Users\Services;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Models\RoleModel;

final class RoleService
{
    public function __construct(private readonly RoleModel $roles, private readonly AuditService $audit)
    {
    }

    public static function create(): self
    {
        return new self(model(RoleModel::class), AuditService::create());
    }

    /** @return list<array<string, mixed>> Rôles internes */
    public function all(): array
    {
        $staff = array_filter($this->roles->withPermissions(), static fn (array $row): bool => Role::tryFrom($row['code'])?->isStaff() ?? false);

        return array_values(array_map(static fn (array $row): array => [
            'id'           => (int) $row['id'],
            'code'         => $row['code'],
            'name'         => $row['name'],
            'description'  => $row['description'],
            'editable'     => $row['code'] !== Role::SuperAdmin->value,
            'member_count' => (int) $row['member_count'],
            'permissions'  => $row['permission_codes'] === null ? [] : explode(',', $row['permission_codes']),
        ], $staff));
    }

    /** @return list<array{code: string, name: string, module: string}> */
    public function permissions(): array
    {
        return $this->roles->permissions();
    }

    /** @param list<string> $codes */
    public function changePermissions(int $roleId, array $codes, CurrentUser $actor): void
    {
        $row  = $this->roles->findRole($roleId) ?? throw ApiException::notFound('Rôle introuvable.');
        $role = Role::tryFrom($row['code']);

        if ($role === null || ! $role->isStaff() || $role === Role::SuperAdmin) {
            throw ApiException::conflict('Les permissions de ce rôle ne sont pas modifiables.');
        }

        if ($actor->hasRole($role->value) && ! $actor->hasRole(Role::SuperAdmin->value)) {
            throw ApiException::forbidden('Vous ne pouvez pas modifier votre propre rôle.');
        }

        $codes = array_values(array_unique($codes));

        if (array_diff($codes, array_column($this->roles->permissions(), 'code')) !== []) {
            throw ApiException::validation(['permissions' => 'Permission inconnue.']);
        }

        $before = $this->roles->permissionCodes($roleId);

        // Personne ne peut accorder un droit qu'il ne possède pas.
        if (array_diff($codes, $before, $actor->permissions) !== []) {
            throw ApiException::forbidden('Vous ne pouvez pas accorder une permission que vous ne possédez pas.');
        }

        $this->roles->atomic(function () use ($roleId, $codes, $before): void {
            $this->roles->replacePermissions($roleId, $codes);
            $this->audit->record('role.permissions_changed', 'role', $roleId, ['permissions' => $before], ['permissions' => $codes]);
        });
    }
}
