<?php

namespace App\Modules\Quotations\Services;

use App\Libraries\Money;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\SettingService;

/** Frais de service prévus : un pourcentage de la marchandise, avec un minimum. À zéro, aucune règle ne s'applique. */
final class ServiceFeeService
{
    /** @param array{percent: string, minimum: string} $rule */
    public function __construct(private readonly array $rule)
    {
    }

    public static function create(): self
    {
        return new self(SettingService::create()->get(Setting::ServiceFee));
    }

    /** @return array{percent: string, minimum: string} */
    public function rule(): array
    {
        return $this->rule;
    }

    public function expected(string $merchandise): string
    {
        $fee = Money::mul($merchandise, bcdiv($this->rule['percent'], '100', 6));

        return Money::compare($fee, $this->rule['minimum']) >= 0 ? $fee : Money::of($this->rule['minimum']);
    }

    public function isReduced(string $merchandise, string $fee): bool
    {
        return Money::compare($fee, $this->expected($merchandise)) < 0;
    }
}
