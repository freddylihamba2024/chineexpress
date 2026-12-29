<?php

namespace App\Modules\ProductImports\Services;

use App\Libraries\Money;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\ExchangeRateService;
use App\Modules\Administration\Services\SettingService;

/** Prix de vente proposé : prix du fournisseur converti en USD, plus la marge, arrondi vers le haut. Hors transport. */
final class PricingService
{
    private const SCALE = 8;

    public function __construct(private readonly SettingService $settings, private readonly ExchangeRateService $rates)
    {
    }

    public static function create(): self
    {
        return new self(SettingService::create(), ExchangeRateService::create());
    }

    /**
     * @param list<array<string, mixed>> $tiers  min_quantity, price, currency
     * @param string|null                $margin     Marge en % ; par défaut celle de la catégorie, sinon la marge générale
     *
     * @return array<string, mixed>
     */
    public function suggest(array $tiers, ?string $margin = null, ?int $categoryId = null): array
    {
        $settings = $this->settings->get(Setting::ImportPricing);
        // Absent des réglages enregistrés avant les marges par catégorie.
        $byCategory = $settings['categories'] ?? [];
        $margin ??= self::marginFor($categoryId, $settings['margin_percent'], $byCategory);
        $this->rates->followYuan();
        $yuan  = $this->rates->yuan();
        $rates = ['USD' => '1', 'CNY' => $yuan['rate'] ?? null];

        return [
            'margin_percent' => $margin,
            'categories'     => $byCategory,
            'rounding'       => $settings['rounding'],
            'auto_rate'      => $settings['auto_rate'] ?? true,
            'cny_rate'       => $rates['CNY'],
            'cny_rate_at'    => $yuan['effective_at'] ?? null,
            'cny_source'     => $yuan['source'] ?? null,
            'tiers'          => array_map(static function (array $tier) use ($margin, $settings, $rates): array {
                $rate = $rates[$tier['currency'] ?? ''] ?? null;
                $cost = $rate === null ? null : bcdiv((string) $tier['price'], $rate, self::SCALE);

                return [
                    'min_quantity' => (int) ($tier['min_quantity'] ?? 1),
                    'price'        => (string) $tier['price'],
                    'currency'     => $tier['currency'],
                    'cost_usd'     => $cost === null ? null : Money::of($cost),
                    'unit_price'   => $cost === null ? null : self::sellingPrice($cost, $margin, $settings['rounding']),
                ];
            }, $tiers),
        ];
    }

    /** @param list<array{category_id: int, margin_percent: string}> $byCategory */
    public static function marginFor(?int $categoryId, string $default, array $byCategory): string
    {
        return array_column($byCategory, 'margin_percent', 'category_id')[$categoryId ?? 0] ?? $default;
    }

    public static function sellingPrice(string $cost, string $margin, string $step): string
    {
        $price = bcmul($cost, bcadd('1', bcdiv($margin, '100', self::SCALE), self::SCALE), self::SCALE);
        $steps = bcdiv($price, $step, 0);

        if (bccomp(bcmul($steps, $step, self::SCALE), $price, self::SCALE) < 0) {
            $steps = bcadd($steps, '1', 0);
        }

        return Money::of(bcmul($steps, $step, 2));
    }
}
