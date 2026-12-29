<?php

namespace App\Libraries;

use Throwable;

/** Taux du jour, lu chez des services publics gratuits et sans clé. Aucune donnée de la plateforme n'est envoyée. */
final class DailyRate
{
    /** Le second ne sert que si le premier ne répond pas. */
    private const SOURCES = [
        'Exchange Rate API'            => 'https://open.er-api.com/v6/latest/USD',
        'Banque centrale européenne' => 'https://api.frankfurter.dev/v1/latest?base=USD&symbols=CNY',
    ];

    /** Yuans pour 1 USD : hors de ces bornes, la réponse est jugée fausse. */
    private const MIN = 3;
    private const MAX = 15;

    /** @return array{rate: string, source: string}|null Yuans pour 1 USD ; null si aucun service ne répond */
    public static function yuan(): ?array
    {
        foreach (self::SOURCES as $source => $url) {
            try {
                $response = service('curlrequest', [], null, null, false)->get($url, ['http_errors' => false, 'connect_timeout' => 3, 'timeout' => 5]);
                $rate     = $response->getStatusCode() === 200 ? self::read((string) $response->getBody()) : null;
            } catch (Throwable) {
                $rate = null;
            }

            if ($rate !== null) {
                return ['rate' => $rate, 'source' => $source];
            }

            log_message('warning', 'Taux du yuan indisponible : {source}.', ['source' => $source]);
        }

        return null;
    }

    public static function read(string $json): ?string
    {
        $body = json_decode($json, true);
        $rate = is_array($body) && ($body['base_code'] ?? $body['base'] ?? null) === 'USD' ? ($body['rates']['CNY'] ?? null) : null;

        return (is_int($rate) || is_float($rate)) && $rate >= self::MIN && $rate <= self::MAX ? number_format($rate, 8, '.', '') : null;
    }
}
