<?php

namespace App\Libraries;

use App\Exceptions\ApiException;

/** Période d'un rapport : celle demandée, ou les 30 derniers jours. */
final class Period
{
    private const MAX_DAYS = 731;

    private function __construct(public readonly string $from, public readonly string $to, public readonly int $days)
    {
    }

    public static function of(?string $from, ?string $to): self
    {
        foreach (['from' => $from, 'to' => $to] as $field => $date) {
            if ($date !== null && (strlen($date) !== 10 || ! Dates::isValid($date))) {
                throw ApiException::validation([$field => 'Date invalide. Exemple : 2027-01-15.']);
            }
        }

        $to ??= gmdate('Y-m-d');
        $from ??= gmdate('Y-m-d', strtotime($to . ' -29 days'));
        $days   = intdiv(strtotime($to) - strtotime($from), 86400) + 1;

        if ($days < 1 || $days > self::MAX_DAYS) {
            throw ApiException::validation(['from' => 'La période doit aller de 1 jour à 2 ans.']);
        }

        return new self($from, $to, $days);
    }

    /** @return array{string, string} Premier et dernier instants */
    public function bounds(): array
    {
        return [$this->from . ' 00:00:00', $this->to . ' 23:59:59'];
    }
}
