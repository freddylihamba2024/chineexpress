<?php

namespace App\Validation;

use App\Libraries\Dates;

/** Règles de format ajoutées à celles de CodeIgniter. */
final class AppRules
{
    public function max_byte(mixed $value, string $max, array $data, ?string &$error = null): bool
    {
        $error = "Ce champ dépasse {$max} caractères.";

        return is_string($value) && strlen($value) <= (int) $max;
    }

    public function code_list(mixed $value, ?string &$error = null): bool
    {
        $error = 'Une liste de codes est attendue.';

        return is_array($value) && array_is_list($value)
            && array_filter($value, static fn ($code): bool => ! is_string($code)) === [];
    }

    /** Montant positif ou nul, deux décimales au plus. */
    public function money(mixed $value, ?string &$error = null): bool
    {
        $error = 'Montant invalide. Exemple : 480.00.';

        return self::isDecimal($value, 14, 2);
    }

    public function positive_money(mixed $value, ?string &$error = null): bool
    {
        $error = 'Le montant doit être supérieur à zéro.';

        return self::isDecimal($value, 14, 2) && (float) $value > 0;
    }

    /** Taux, poids ou volume strictement positif. Exemple : positive_decimal[6,3]. */
    public function positive_decimal(mixed $value, string $size, array $data, ?string &$error = null): bool
    {
        $error              = 'Un nombre supérieur à zéro est attendu.';
        [$digits, $decimals] = array_map(intval(...), explode(',', $size));

        return self::isDecimal($value, $digits, $decimals) && (float) $value > 0;
    }

    public function iso_date(mixed $value, ?string &$error = null): bool
    {
        $error = 'Date invalide. Exemple : 2027-01-15.';

        return is_string($value) && Dates::isValid($value);
    }

    /** Refuse tout lien qui n'est pas http(s), comme « javascript: ». */
    public function http_url(mixed $value, ?string &$error = null): bool
    {
        $error = 'Lien invalide. Il doit commencer par https://.';

        return is_string($value) && preg_match('#^https?://[^\s<>"]+$#i', $value) === 1 && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    public function boolean(mixed $value, ?string &$error = null): bool
    {
        $error = 'Répondez par vrai ou faux.';

        return in_array($value, [true, false, 0, 1, '0', '1'], true);
    }

    /** Caractéristiques libres : { "Couleur": "Noir" }. */
    public function text_map(mixed $value, ?string &$error = null): bool
    {
        $error = 'Caractéristiques invalides : 30 au plus, 255 caractères chacune.';

        if (! is_array($value) || count($value) > 30 || ($value !== [] && array_is_list($value))) {
            return false;
        }

        foreach ($value as $key => $text) {
            if (mb_strlen((string) $key) > 100 || ! is_scalar($text) || mb_strlen((string) $text) > 255) {
                return false;
            }
        }

        return true;
    }

    private static function isDecimal(mixed $value, int $digits, int $decimals): bool
    {
        return (is_string($value) || is_int($value) || is_float($value))
            && preg_match("/^\\d{1,{$digits}}(\\.\\d{1,{$decimals}})?$/", (string) $value) === 1;
    }
}
