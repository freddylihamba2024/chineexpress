<?php

namespace App\Modules\Authentication\DTO;

/** Le refresh token part dans un cookie HttpOnly, jamais dans le corps de la réponse. */
final class IssuedSession
{
    public function __construct(
        public readonly int $userId,
        public readonly string $accessToken,
        public readonly int $expiresIn,
        #[\SensitiveParameter]
        public readonly string $refreshToken,
    ) {
    }
}
