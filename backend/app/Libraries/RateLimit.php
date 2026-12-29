<?php

namespace App\Libraries;

use App\Exceptions\ApiException;

final class RateLimit
{
    /** Lève une erreur 429 au-delà de $max appels par période. */
    public static function hit(string $action, string $subject, int $max, int $seconds): void
    {
        if (! self::allows($action, $subject, $max, $seconds)) {
            throw ApiException::tooManyRequests();
        }
    }

    public static function allows(string $action, string $subject, int $max, int $seconds): bool
    {
        // L'empreinte évite de stocker un téléphone ou une adresse IP dans le cache.
        return service('throttler')->check($action . '_' . hash('sha256', $subject), $max, $seconds);
    }
}
