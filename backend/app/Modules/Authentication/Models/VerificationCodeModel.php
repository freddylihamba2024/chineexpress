<?php

namespace App\Modules\Authentication\Models;

use App\Models\BaseModel;

class VerificationCodeModel extends BaseModel
{
    protected $table         = 'verification_codes';
    protected $allowedFields = ['user_id', 'purpose', 'code_hash', 'expires_at'];

    /** Remplace les codes précédents : un seul code est valable à la fois. */
    public function replaceCode(int $userId, string $purpose, string $codeHash, int $ttl): void
    {
        $this->consumeAll($userId, $purpose);
        $this->db->query(
            'INSERT INTO verification_codes (user_id, purpose, code_hash, expires_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))',
            [$userId, $purpose, $codeHash, $ttl],
        );
    }

    /**
     * Compte la tentative avant de renvoyer le code : des essais simultanés
     * ne peuvent pas dépasser la limite.
     *
     * @return string|null Empreinte du code, ou null s'il n'y a plus de tentative possible
     */
    public function takeAttempt(int $userId, string $purpose, int $maxAttempts): ?string
    {
        $row = $this->db->query(
            'SELECT id, code_hash FROM verification_codes
              WHERE user_id = ? AND purpose = ? AND consumed_at IS NULL AND expires_at > NOW()
              ORDER BY id DESC LIMIT 1',
            [$userId, $purpose],
        )->getRowArray();

        if ($row === null) {
            return null;
        }

        $this->db->query('UPDATE verification_codes SET attempts = attempts + 1 WHERE id = ? AND attempts < ?', [$row['id'], $maxAttempts]);

        return $this->db->affectedRows() === 1 ? $row['code_hash'] : null;
    }

    public function consumeAll(int $userId, string $purpose): int
    {
        $this->db->query(
            'UPDATE verification_codes SET consumed_at = NOW() WHERE user_id = ? AND purpose = ? AND consumed_at IS NULL',
            [$userId, $purpose],
        );

        return $this->db->affectedRows();
    }
}
