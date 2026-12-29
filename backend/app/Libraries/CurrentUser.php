<?php

namespace App\Libraries;

use App\Exceptions\ApiException;

/** Utilisateur authentifié, avec ses droits relus en base à chaque requête. */
final class CurrentUser
{
    /**
     * @param list<string> $roles
     * @param list<string> $permissions
     */
    public function __construct(
        public readonly int $id,
        public readonly array $roles,
        public readonly array $permissions,
        public readonly string $sessionId,
    ) {
    }

    public function can(string $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles, true);
    }

    public function authorize(string $permission): void
    {
        if (! $this->can($permission)) {
            throw ApiException::forbidden();
        }
    }
}
