<?php

namespace App\Libraries;

/** Numéros stockés au format international, pour qu'un même numéro n'ait qu'une écriture. */
final class PhoneNumber
{
    private const DEFAULT_COUNTRY_CODE = '243';

    /** « 081 234 5678 » devient « +243812345678 ». Null si le numéro est invalide. */
    public static function normalize(string $input): ?string
    {
        $number = preg_replace('/[\s().\-]+/', '', $input) ?? '';

        if (str_starts_with($number, '00')) {
            $number = '+' . substr($number, 2);
        } elseif (preg_match('/^0\d{9}$/', $number) === 1) {
            $number = '+' . self::DEFAULT_COUNTRY_CODE . substr($number, 1);
        } elseif (preg_match('/^' . self::DEFAULT_COUNTRY_CODE . '\d{9}$/', $number) === 1) {
            $number = '+' . $number;
        }

        if (preg_match('/^\+[1-9]\d{8,14}$/', $number) !== 1) {
            return null;
        }

        // Numéros congolais : exactement 9 chiffres après l'indicatif, sans 0 initial.
        if (str_starts_with($number, '+243') && preg_match('/^\+243[1-9]\d{8}$/', $number) !== 1) {
            return null;
        }

        return $number;
    }
}
