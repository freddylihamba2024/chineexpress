<?php

namespace App\Modules\Logistics\Enums;

use App\Modules\Orders\Enums\OrderStatus;

/** Valeurs de shipments.status. */
enum ShipmentStatus: string
{
    case Preparing      = 'preparing';
    case PickedUp       = 'picked_up';
    case InTransit      = 'in_transit';
    case Customs        = 'customs';
    case Arrived        = 'arrived';
    case OutForDelivery = 'out_for_delivery';
    case Delivered      = 'delivered';
    case Exception      = 'exception';
    case Cancelled      = 'cancelled';

    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Cancelled], true);
    }

    /** La marchandise passe aux mains du client. */
    public function isHandover(): bool
    {
        return in_array($this, [self::OutForDelivery, self::Delivered], true);
    }

    /** Étape de la commande que cet événement fait atteindre. */
    public function orderStatus(): ?OrderStatus
    {
        return match ($this) {
            self::PickedUp, self::InTransit, self::Customs => OrderStatus::Shipping,
            self::Arrived                                  => OrderStatus::Arrived,
            self::OutForDelivery, self::Delivered          => OrderStatus::Delivery,
            default                                        => null,
        };
    }
}
