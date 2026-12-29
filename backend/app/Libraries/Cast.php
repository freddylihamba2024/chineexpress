<?php

namespace App\Libraries;

/** Conversion des valeurs MySQL, toujours lues en texte, vers les types de l'API. */
final class Cast
{
    public static function int(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    /** @return array<mixed>|null */
    public static function json(?string $value): ?array
    {
        return $value === null ? null : json_decode($value, true, flags: JSON_THROW_ON_ERROR);
    }

    public static function name(?string $firstName, ?string $lastName): ?string
    {
        return $firstName === null ? null : trim($firstName . ' ' . $lastName);
    }

    /** Texte saisi, sans espaces autour ; vide devient null. */
    public static function text(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
