<?php

namespace App\Modules\Users\Models;

use App\Models\BaseModel;

class RoleModel extends BaseModel
{
    protected $table = 'roles';

    /** @return list<array<string, mixed>> */
    public function withPermissions(): array
    {
        return $this->db->query(
            'SELECT r.id, r.code, r.name, r.description, GROUP_CONCAT(p.code ORDER BY p.code) AS permission_codes,
                    (SELECT COUNT(*) FROM user_roles ur JOIN users u ON u.id = ur.user_id WHERE ur.role_id = r.id AND u.status = \'active\' AND u.deleted_at IS NULL) AS member_count
               FROM roles r
               LEFT JOIN role_permissions rp ON rp.role_id = r.id
               LEFT JOIN permissions p ON p.id = rp.permission_id
              GROUP BY r.id, r.code, r.name, r.description
              ORDER BY r.id',
        )->getResultArray();
    }

    /** @return array{id: string, code: string}|null */
    public function findRole(int $id): ?array
    {
        return $this->db->query('SELECT id, code FROM roles WHERE id = ?', [$id])->getRowArray();
    }

    /** @return list<string> */
    public function permissionCodes(int $roleId): array
    {
        return array_column($this->db->query(
            'SELECT p.code FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = ? ORDER BY p.code',
            [$roleId],
        )->getResultArray(), 'code');
    }

    /** @return list<array{code: string, name: string, module: string}> */
    public function permissions(): array
    {
        return $this->db->query('SELECT code, name, module FROM permissions ORDER BY id')->getResultArray();
    }

    /** @param list<string> $codes */
    public function replacePermissions(int $roleId, array $codes): void
    {
        $this->db->query('DELETE FROM role_permissions WHERE role_id = ?', [$roleId]);

        if ($codes !== []) {
            $this->db->query(
                'INSERT INTO role_permissions (role_id, permission_id) SELECT ?, id FROM permissions WHERE code IN ?',
                [$roleId, $codes],
            );
        }
    }
}
