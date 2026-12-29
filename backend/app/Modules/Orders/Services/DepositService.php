<?php

namespace App\Modules\Orders\Services;

use App\Libraries\Money;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;

/**
 * Acompte minimum sur la marchandise et les frais, si l'administrateur l'accepte.
 * Il confirme la commande ; une commande confirmée ne dépend plus du réglage.
 */
final class DepositService
{
    /** @param array{enabled: bool, percent: int, message: ?string} $setting */
    public function __construct(private readonly array $setting)
    {
    }

    public static function create(): self
    {
        return new self(SettingService::create()->get(Setting::Deposit));
    }

    /**
     * Acompte proposé au client ; null s'il faut payer la totalité. Après un remboursement, la totalité est demandée.
     *
     * @param array<string, mixed> $order
     *
     * @return array{percent: int, amount: string, message: ?string}|null
     */
    public function offer(array $order): ?array
    {
        if ($this->setting['enabled'] !== true
            || $order['confirmed_at'] !== null
            || OrderStatus::from($order['order_status'])->isFinal()
            || ! in_array($order['payment_status'], [PaymentStatus::Unpaid->value, PaymentStatus::PartiallyPaid->value], true)
        ) {
            return null;
        }

        return [
            'percent' => $this->setting['percent'],
            'amount'  => Money::div(Money::mul($order['total_amount'], $this->setting['percent']), 100),
            'message' => $this->setting['message'],
        ];
    }

    /** @param array<string, mixed> $order Comptes à jour */
    public function isReached(array $order): bool
    {
        $offer = $this->offer($order);

        return $offer !== null && Money::isPositive($order['amount_paid']) && Money::compare($order['amount_paid'], $offer['amount']) >= 0;
    }

    /**
     * Totalité payée, ou commande confirmée par un acompte.
     *
     * @param array<string, mixed> $order
     */
    public static function allowsPurchase(array $order): bool
    {
        return $order['payment_status'] === PaymentStatus::Paid->value
            || ($order['payment_status'] === PaymentStatus::PartiallyPaid->value && $order['confirmed_at'] !== null);
    }
}
