<?php

namespace App\Modules\Orders\Enums;

use App\Libraries\Money;

/** Valeurs de orders.payment_status : marchandise et frais, hors transport. */
enum PaymentStatus: string
{
    case Unpaid            = 'unpaid';
    case PartiallyPaid     = 'partially_paid';
    case Paid              = 'paid';
    case Refunded          = 'refunded';
    case PartiallyRefunded = 'partially_refunded';

    /** @param string $paid Montant reçu, remboursements déduits */
    public static function of(string $total, string $paid, bool $hasRefund): self
    {
        return match (true) {
            Money::compare($paid, $total) >= 0 => self::Paid,
            Money::isPositive($paid)           => $hasRefund ? self::PartiallyRefunded : self::PartiallyPaid,
            default                            => $hasRefund ? self::Refunded : self::Unpaid,
        };
    }
}
