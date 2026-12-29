<?php

namespace App\Modules\Authentication\Services;

use Config\Auth;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;
use Throwable;

/** Jeton d'accès signé, de courte durée. Il ne contient ni rôle ni donnée personnelle. */
final class AccessTokenService
{
    private const ALGORITHM = 'HS256';

    public function __construct(private readonly Auth $config)
    {
        if (strlen($config->jwtSecret) < 32) {
            throw new RuntimeException('auth.jwtSecret doit contenir au moins 32 caractères (fichier .env).');
        }
    }

    public function issue(int $userId, string $sessionId): string
    {
        $now = time();

        return JWT::encode([
            'iss' => $this->config->issuer,
            'sub' => (string) $userId,
            'sid' => $sessionId,
            'iat' => $now,
            'exp' => $now + $this->config->accessTtl,
        ], $this->config->jwtSecret, self::ALGORITHM);
    }

    /** @return array{user_id: int, session_id: string}|null */
    public function verify(string $token): ?array
    {
        try {
            $claims = JWT::decode($token, new Key($this->config->jwtSecret, self::ALGORITHM));
        } catch (Throwable) {
            return null;
        }

        if (($claims->iss ?? null) !== $this->config->issuer || ! isset($claims->sub, $claims->sid, $claims->exp)) {
            return null;
        }

        return ['user_id' => (int) $claims->sub, 'session_id' => (string) $claims->sid];
    }
}
