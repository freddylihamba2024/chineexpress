<?php

namespace App\Libraries;

/**
 * Identifiant unique de la requête, partagé entre les logs et la réponse HTTP.
 */
final class RequestId
{
    private static ?string $current = null;

    public static function current(): string
    {
        return self::$current ??= bin2hex(random_bytes(8));
    }
}
