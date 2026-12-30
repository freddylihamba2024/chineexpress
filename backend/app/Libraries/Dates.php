<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;

/** Dates reçues en ISO 8601, stockées en UTC. */
final class Dates
{
    private const FORMAT = '/^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:?\d{2})?)?$/';

    public static function isValid(string $input): bool
    {
        if (preg_match(self::FORMAT, $input) !== 1 || date_create_immutable($input) === false) {
            return false;
        }

        // Refuse les dates impossibles comme le 31 février, que PHP reporte au mois suivant.
        return checkdate((int) substr($input, 5, 2), (int) substr($input, 8, 2), (int) substr($input, 0, 4));
    }

    public static function toSql(?string $input): ?string
    {
        if ($input === null || $input === '') {
            return null;
        }

        $utc = new DateTimeZone('UTC');

        return (new DateTimeImmutable($input, $utc))->setTimezone($utc)->format('Y-m-d H:i:s');
    }

    /** Une échéance donnée sans heure court jusqu'à la fin de la journée. */
    public static function deadline(?string $input): ?string
    {
        return $input !== null && strlen($input) === 10 ? $input . ' 23:59:59' : self::toSql($input);
    }

    public static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    /** Date UTC de la base, telle qu'on l'écrit à un client : 30/12/2026 à 14:00 */
    public static function inKinshasa(string $sql): string
    {
        return (new DateTimeImmutable($sql, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Africa/Kinshasa'))->format('d/m/Y à H:i');
    }

    public static function inDays(int $days): string
    {
        return gmdate('Y-m-d H:i:s', time() + $days * 86400);
    }
}
