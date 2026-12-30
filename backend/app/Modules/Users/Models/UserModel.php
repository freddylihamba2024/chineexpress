<?php

namespace App\Modules\Users\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class UserModel extends BaseModel
{
    private const PUBLIC_COLUMNS = 'u.id, u.first_name, u.last_name, u.email, u.phone, u.account_type, u.status, u.email_verified_at, u.phone_verified_at, u.last_login_at, u.created_at';

    private const DUPLICATE_KEY = 1062;

    protected $table         = 'users';
    protected $allowedFields = ['first_name', 'last_name', 'email', 'phone', 'password_hash', 'account_type', 'status'];

    /** @return array<string, mixed>|null Compte non supprimé, sans le mot de passe */
    public function findPublic(int $id): ?array
    {
        return $this->db->query('SELECT ' . self::PUBLIC_COLUMNS . ' FROM users u WHERE u.id = ? AND u.deleted_at IS NULL', [$id])->getRowArray();
    }

    /** @return array{id: string, status: string, password_hash: string}|null */
    public function findCredentials(string $phoneOrEmail): ?array
    {
        $column = str_contains($phoneOrEmail, '@') ? 'email' : 'phone';

        return $this->db->query(
            "SELECT id, status, password_hash FROM users WHERE {$column} = ? AND deleted_at IS NULL",
            [$phoneOrEmail],
        )->getRowArray();
    }

    public function findPasswordHash(int $id): ?string
    {
        return $this->db->query('SELECT password_hash FROM users WHERE id = ? AND deleted_at IS NULL', [$id])->getRowArray()['password_hash'] ?? null;
    }

    /** @return list<string> */
    public function roleCodes(int $id): array
    {
        return array_column($this->db->query(
            'SELECT r.code FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? ORDER BY r.code',
            [$id],
        )->getResultArray(), 'code');
    }

    /** @return list<string> */
    public function permissionCodes(int $id): array
    {
        return array_column($this->db->query(
            'SELECT DISTINCT p.code
               FROM user_roles ur
               JOIN role_permissions rp ON rp.role_id = ur.role_id
               JOIN permissions p ON p.id = rp.permission_id
              WHERE ur.user_id = ?
              ORDER BY p.code',
            [$id],
        )->getResultArray(), 'code');
    }

    /** @return list<array<string, mixed>> Comptes internes actifs qui ont cette permission : id, first_name, last_name */
    public function staffWith(string $permission): array
    {
        return $this->db->query(
            "SELECT DISTINCT u.id, u.first_name, u.last_name
               FROM users u
               JOIN user_roles ur ON ur.user_id = u.id
               JOIN role_permissions rp ON rp.role_id = ur.role_id
               JOIN permissions p ON p.id = rp.permission_id
              WHERE u.account_type = 'staff' AND u.status = 'active' AND u.deleted_at IS NULL AND p.code = ?
              ORDER BY u.first_name, u.last_name, u.id",
            [$permission],
        )->getResultArray();
    }

    /** @return list<string> Champs déjà utilisés, même par un compte supprimé (clés uniques) */
    public function takenFields(?string $phone, ?string $email, ?int $exceptId = null): array
    {
        $row = $this->db->query(
            'SELECT COALESCE(SUM(phone = ?), 0) AS phone, COALESCE(SUM(email = ?), 0) AS email
               FROM users WHERE (phone = ? OR email = ?) AND id <> ?',
            [$phone, $email, $phone, $email, $exceptId ?? 0],
        )->getRowArray();

        return array_keys(array_filter($row, static fn ($count): bool => (int) $count > 0));
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return int|null Null si le téléphone ou l'e-mail vient d'être pris par une autre requête
     */
    public function register(array $data): ?int
    {
        try {
            $this->db->table('users')->insert($data);
        } catch (DatabaseException $e) {
            if ($e->getCode() === self::DUPLICATE_KEY) {
                return null;
            }

            throw $e;
        }

        return (int) $this->db->insertID();
    }

    /** @return bool False si l'e-mail vient d'être pris par une autre requête */
    public function changeIdentity(int $id, string $firstName, string $lastName, ?string $email): bool
    {
        try {
            // Un nouvel e-mail n'est plus considéré comme vérifié. MySQL évalue les affectations dans l'ordre.
            $this->db->query(
                'UPDATE users SET email_verified_at = IF(email <=> ?, email_verified_at, NULL), first_name = ?, last_name = ?, email = ? WHERE id = ?',
                [$email, $firstName, $lastName, $email, $id],
            );
        } catch (DatabaseException $e) {
            if ($e->getCode() === self::DUPLICATE_KEY) {
                return false;
            }

            throw $e;
        }

        return true;
    }

    public function changePassword(int $id, string $hash): void
    {
        $this->db->query('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $id]);
    }

    /** Le code reçu par e-mail prouve l'accès à la boîte ; une invitation devient un compte actif. */
    public function confirmByEmail(int $id): void
    {
        $this->db->query(
            "UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()), status = IF(status = 'pending', 'active', status) WHERE id = ?",
            [$id],
        );
    }

    public function confirmPhone(int $id): void
    {
        $this->db->query('UPDATE users SET phone_verified_at = NOW() WHERE id = ?', [$id]);
    }

    public function changeStatus(int $id, string $status): void
    {
        $this->db->query('UPDATE users SET status = ? WHERE id = ?', [$status, $id]);
    }

    public function touchLogin(int $id): void
    {
        $this->db->query('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    /** @param list<string> $roleCodes */
    public function replaceRoles(int $id, array $roleCodes, ?int $assignedBy): void
    {
        $this->db->query('DELETE FROM user_roles WHERE user_id = ?', [$id]);
        $this->db->query(
            'INSERT INTO user_roles (user_id, role_id, assigned_by) SELECT ?, id, ? FROM roles WHERE code IN ?',
            [$id, $assignedBy, $roleCodes],
        );
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageOfStaff(?string $search, ?string $status, ?string $role, int $page, int $perPage): array
    {
        $builder = $this->db->table('users u')->where('u.account_type', 'staff')->where('u.deleted_at', null);

        if ($search !== null) {
            $builder->groupStart()
                ->like('u.first_name', $search)->orLike('u.last_name', $search)
                ->orLike('u.email', $search)->orLike('u.phone', $search)
                ->groupEnd();
        }

        if ($status !== null) {
            $builder->where('u.status', $status);
        }

        if ($role !== null) {
            $builder->where('EXISTS (SELECT 1 FROM user_roles fr JOIN roles f ON f.id = fr.role_id WHERE fr.user_id = u.id AND f.code = '
                . $this->db->escape($role) . ')', null, false);
        }

        $total = $builder->countAllResults(false);
        $rows  = $builder
            ->select(self::PUBLIC_COLUMNS)
            ->select('(SELECT GROUP_CONCAT(r.code ORDER BY r.code) FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = u.id) AS role_codes', false)
            ->orderBy('u.last_name')->orderBy('u.id')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()->getResultArray();

        return ['rows' => $rows, 'total' => $total];
    }
}
