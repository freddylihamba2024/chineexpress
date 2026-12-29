<?php

namespace App\Modules\Administration\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\DailyRate;
use App\Libraries\Dates;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Models\ExchangeRateModel;

/** Taux de change exprimés pour 1 USD. Un taux n'est jamais modifié : on en ajoute un nouveau. */
final class ExchangeRateService
{
    public const BASE = 'USD';

    private const CHECKED = 'yuan_rate_checked';

    public function __construct(private readonly ExchangeRateModel $rates, private readonly AuditService $audit)
    {
    }

    public static function create(): self
    {
        return new self(model(ExchangeRateModel::class), AuditService::create());
    }

    /** Nombre d'unités de $quote pour 1 USD à cette date ; null si aucun taux n'est enregistré. */
    public function rate(string $quote, ?string $at = null): ?string
    {
        return $quote === self::BASE ? '1' : ($this->rates->effective(self::BASE, $quote, $at ?? Dates::now())['rate'] ?? null);
    }

    /** @return array{rate: string, effective_at: string, source: string|null}|null Yuans pour 1 USD */
    public function yuan(): ?array
    {
        return $this->rates->effective(self::BASE, 'CNY', Dates::now());
    }

    /** Suit le taux du jour si le réglage le demande. Le service est interrogé toutes les 6 heures, ou 1 heure après un échec. */
    public function followYuan(): void
    {
        if (ENVIRONMENT === 'testing' || ! (SettingService::create()->get(Setting::ImportPricing)['auto_rate'] ?? true) || cache(self::CHECKED) !== null) {
            return;
        }

        // Noté avant l'appel : les requêtes simultanées n'attendent pas le même service.
        cache()->save(self::CHECKED, 1, HOUR);

        if ($this->fetchYuan() !== null) {
            cache()->save(self::CHECKED, 1, 6 * HOUR);
        }
    }

    /** Demande immédiate d'un administrateur. */
    public function refreshYuan(): void
    {
        $id = $this->fetchYuan(service('authContext')->idOrNull())
            ?? throw new ApiException(503, 'rate_unavailable', 'Le taux du jour est indisponible. Réessayez plus tard ou saisissez-le à la main.');

        if ($id > 0) {
            $this->audit->record('exchange_rate.created', 'exchange_rate', $id, null, ['quote' => 'CNY', 'rate' => $this->yuan()['rate'] ?? null]);
        }
    }

    /** @return int|null Entrée ajoutée à l'historique ; 0 si le taux du jour y est déjà, null si aucun service ne répond */
    private function fetchYuan(?int $actorId = null): ?int
    {
        $today = DailyRate::yuan();

        if ($today === null) {
            return null;
        }

        $last = $this->yuan();

        if ($last !== null && $last['effective_at'] >= gmdate('Y-m-d 00:00:00') && bccomp($last['rate'], $today['rate'], 8) === 0) {
            return 0;
        }

        return $this->rates->record([
            'base_currency'  => self::BASE,
            'quote_currency' => 'CNY',
            'rate'           => $today['rate'],
            'effective_at'   => Dates::now(),
            'source'         => $today['source'],
            'created_by'     => $actorId,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function current(): array
    {
        return array_values(array_filter(array_map(
            fn (string $quote): ?array => $this->rates->effective(self::BASE, $quote, Dates::now()),
            ['CDF', 'CNY'],
        )));
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function history(?string $quote, int $page, int $perPage): array
    {
        $result         = $this->rates->history($quote, $page, $perPage);
        $result['rows'] = array_map(static fn (array $row): array => [
            'id'             => (int) $row['id'],
            'base_currency'  => $row['base_currency'],
            'quote_currency' => $row['quote_currency'],
            'rate'           => $row['rate'],
            'effective_at'   => $row['effective_at'],
            'source'         => $row['source'],
            'created_by'     => Cast::name($row['first_name'], $row['last_name']),
            'created_at'     => $row['created_at'],
        ], $result['rows']);

        return $result;
    }

    /** @param array<string, mixed> $data */
    public function record(array $data, int $actorId): void
    {
        $effectiveAt = Dates::toSql($data['effective_at']) ?? Dates::now();

        // Un taux antidaté changerait la conversion de paiements déjà faits.
        if ($effectiveAt < gmdate('Y-m-d 00:00:00')) {
            throw ApiException::validation(['effective_at' => "La date d'effet ne peut pas être passée."]);
        }

        $id = $this->rates->record([
            'base_currency'  => self::BASE,
            'quote_currency' => $data['quote_currency'],
            'rate'           => (string) $data['rate'],
            'effective_at'   => $effectiveAt,
            'source'         => $data['source'],
            'created_by'     => $actorId,
        ]);
        $this->audit->record('exchange_rate.created', 'exchange_rate', $id, null, ['quote' => $data['quote_currency'], 'rate' => (string) $data['rate'], 'effective_at' => $effectiveAt]);
    }
}
