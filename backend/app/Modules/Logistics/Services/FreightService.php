<?php

namespace App\Modules\Logistics\Services;

use App\Exceptions\ApiException;
use App\Libraries\Money;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\SettingService;

/** Calculateur de fret public, à partir des tarifs fixés dans les paramètres. */
final class FreightService
{
    public function __construct(private readonly SettingService $settings)
    {
    }

    public static function create(): self
    {
        return new self(SettingService::create());
    }

    /** @return list<array<string, mixed>> */
    public function rates(): array
    {
        return $this->settings->get(Setting::FreightRates);
    }

    /**
     * Estimation indicative : le prix final est fixé sur la commande.
     *
     * @param array<string, mixed> $data
     *
     * @return list<array<string, mixed>> Une option par tarif applicable, de la moins chère à la plus chère
     */
    public function estimate(array $data): array
    {
        if ($data['weight_kg'] === null && $data['volume_m3'] === null) {
            throw ApiException::validation(['weight_kg' => 'Indiquez le poids ou le volume.']);
        }

        $options = [];

        foreach ($this->rates() as $rate) {
            $measure = $rate['unit'] === 'kg' ? $data['weight_kg'] : $data['volume_m3'];

            if ($measure === null || ! self::matches($rate, $data)) {
                continue;
            }

            $price     = Money::mul($rate['unit_price'], (string) $measure);
            $options[] = [
                'transport_mode' => $rate['transport_mode'],
                'destination'    => $rate['destination'],
                'goods_category' => $rate['goods_category'],
                'price'          => Money::compare($price, $rate['minimum_price']) < 0 ? $rate['minimum_price'] : $price,
                'currency_code'  => 'USD',
                'days_min'       => $rate['days_min'],
                'days_max'       => $rate['days_max'],
            ];
        }

        usort($options, static fn (array $a, array $b): int => Money::compare($a['price'], $b['price']));

        return $options;
    }

    /**
     * @param array<string, mixed> $rate
     * @param array<string, mixed> $data
     */
    private static function matches(array $rate, array $data): bool
    {
        foreach (['transport_mode', 'destination', 'goods_category'] as $field) {
            if ($data[$field] !== null && mb_strtolower($data[$field]) !== mb_strtolower($rate[$field])) {
                return false;
            }
        }

        return true;
    }
}
