<?php

namespace App\Modules\Authentication\Models;

use App\Models\BaseModel;

/** Seule l'empreinte SHA-256 des jetons est stockée. */
class RefreshTokenModel extends BaseModel
{
    protected $table         = 'refresh_tokens';
    protected $allowedFields = ['user_id', 'token_hash', 'family_id', 'expires_at', 'ip_address', 'user_agent'];

    public function store(int $userId, string $hash, string $familyId, int $ttl, ?string $ip, ?string $userAgent): void
    {
        $this->db->query(
            'INSERT INTO refresh_tokens (user_id, token_hash, family_id, expires_at, ip_address, user_agent)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND), ?, ?)',
            [$userId, $hash, $familyId, $ttl, $ip, $userAgent === null ? null : mb_substr($userAgent, 0, 500)],
        );
    }

    /**
     * Verrouille le jeton : deux renouvellements simultanés sont traités l'un après l'autre.
     *
     * @return array{id: string, user_id: string, family_id: string, is_expired: string, revoked_seconds_ago: string|null}|null
     */
    public function findByHashForUpdate(string $hash): ?array
    {
        return $this->db->query(
            'SELECT id, user_id, family_id, expires_at <= NOW() AS is_expired,
                    TIMESTAMPDIFF(SECOND, revoked_at, NOW()) AS revoked_seconds_ago
               FROM refresh_tokens
              WHERE token_hash = ?
                FOR UPDATE',
            [$hash],
        )->getRowArray();
    }

    /** Une « famille » correspond à une session sur un appareil. */
    public function isSessionActive(int $userId, string $familyId): bool
    {
        return $this->db->query(
            'SELECT 1 FROM refresh_tokens
              WHERE family_id = ? AND user_id = ? AND revoked_at IS NULL AND expires_at > NOW() LIMIT 1',
            [$familyId, $userId],
        )->getRowArray() !== null;
    }

    public function revoke(int $id): void
    {
        $this->db->query('UPDATE refresh_tokens SET revoked_at = NOW() WHERE id = ? AND revoked_at IS NULL', [$id]);
    }

    public function revokeFamily(string $familyId): void
    {
        $this->db->query('UPDATE refresh_tokens SET revoked_at = NOW() WHERE family_id = ? AND revoked_at IS NULL', [$familyId]);
    }

    public function revokeAllForUser(int $userId, ?string $exceptFamilyId = null): void
    {
        $this->db->query(
            'UPDATE refresh_tokens SET revoked_at = NOW() WHERE user_id = ? AND revoked_at IS NULL AND family_id <> ?',
            [$userId, $exceptFamilyId ?? ''],
        );
    }
}
