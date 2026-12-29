<?php

namespace App\Libraries;

/** Montants en chaînes décimales : jamais de nombre flottant dans un calcul financier. */
final class Money
{
    private const SCALE = 10;

    /** Arrondi commercial au centime. */
    public static function of(string|int|float|null $amount): string
    {
        $value = is_float($amount) ? sprintf('%.8F', $amount) : (string) ($amount ?? '0');
        $half  = bccomp($value, '0', self::SCALE) < 0 ? '-0.005' : '0.005';

        // bcadd tronque : ajouter un demi-centime revient à arrondir.
        $rounded = bcadd($value, $half, 2);

        return bccomp($rounded, '0', 2) === 0 ? '0.00' : $rounded;
    }

    public static function add(string|int|float|null ...$amounts): string
    {
        return array_reduce($amounts, static fn (string $sum, $amount): string => bcadd($sum, self::of($amount), 2), '0.00');
    }

    public static function sub(string|int|float|null $from, string|int|float|null $amount): string
    {
        return bcsub(self::of($from), self::of($amount), 2);
    }

    public static function mul(string|int|float|null $amount, string|int $factor): string
    {
        return self::of(bcmul((string) $amount, (string) $factor, self::SCALE));
    }

    public static function div(string|int|float|null $amount, string|int $divisor): string
    {
        return self::of(bcdiv((string) $amount, (string) $divisor, self::SCALE));
    }

    /** Résultat négatif, nul ou positif, comme l'opérateur <=>. */
    public static function compare(string|int|float|null $a, string|int|float|null $b): int
    {
        return bccomp(self::of($a), self::of($b), 2);
    }

    public static function isPositive(string|int|float|null $amount): bool
    {
        return self::compare($amount, '0') > 0;
    }
}
