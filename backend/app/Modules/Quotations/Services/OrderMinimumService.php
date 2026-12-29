<?php

namespace App\Modules\Quotations\Services;

use App\Libraries\Money;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\SettingService;

/** Montant minimum de marchandise par commande, en USD, hors frais et transport. À zéro, aucune règle ne s'applique. */
final class OrderMinimumService
{
    public function __construct(private readonly string $amount)
    {
    }

    public static function create(): self
    {
        return new self(Money::of(SettingService::create()->get(Setting::OrderMinimum)));
    }

    public function amount(): string
    {
        return $this->amount;
    }

    public function isMissed(string $merchandise): bool
    {
        return Money::compare($merchandise, $this->amount) < 0;
    }
}
