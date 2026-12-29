<?php

namespace App\Modules\Logistics\Enums;

/** Valeurs de deliveries.delivery_status. « delivered » exige une confirmation de remise. */
enum DeliveryStatus: string
{
    case Pending        = 'pending';
    case Scheduled      = 'scheduled';
    case OutForDelivery = 'out_for_delivery';
    case Delivered      = 'delivered';
    case Failed         = 'failed';
    case Returned       = 'returned';

    public function canBecome(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Pending        => [self::Scheduled, self::OutForDelivery, self::Returned],
            self::Scheduled      => [self::Scheduled, self::OutForDelivery, self::Returned],
            self::OutForDelivery => [self::Delivered, self::Failed, self::Returned],
            self::Failed         => [self::Scheduled, self::OutForDelivery, self::Returned],
            default              => [],
        }, true);
    }
}
