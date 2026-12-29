<?php

namespace App\Modules\Orders\Enums;

/** Valeurs de orders.order_status, dans l'ordre du parcours. */
enum OrderStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case Confirmed       = 'confirmed';
    case Procurement     = 'procurement';
    case InProduction    = 'in_production';
    case ReadyToShip     = 'ready_to_ship';
    case Shipping        = 'shipping';
    case Arrived         = 'arrived';
    case Delivery        = 'delivery';
    case Completed       = 'completed';
    case OnHold          = 'on_hold';
    case Cancelled       = 'cancelled';

    /** Fait partie du parcours normal, hors pause et annulation. */
    public function isStep(): bool
    {
        return ! in_array($this, [self::OnHold, self::Cancelled], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }

    public function isBefore(self $other): bool
    {
        return $this->rank() < $other->rank();
    }

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'En attente de paiement',
            self::Confirmed       => 'Confirmée',
            self::Procurement     => 'Achat en Chine',
            self::InProduction    => 'En préparation',
            self::ReadyToShip     => 'Prête à expédier',
            self::Shipping        => 'En transport',
            self::Arrived         => 'Arrivée en RDC',
            self::Delivery        => 'En livraison',
            self::Completed       => 'Terminée',
            self::OnHold          => 'En pause',
            self::Cancelled       => 'Annulée',
        };
    }

    private function rank(): int
    {
        return array_search($this, self::cases(), true);
    }
}
