<?php

namespace App\Modules\Procurement\Enums;

/** Valeurs de purchase_orders.procurement_status : l'avancement en Chine, tenu par le partenaire. */
enum ProcurementStep: string
{
    case Pending           = 'pending';
    case SupplierPayment   = 'supplier_payment';
    case SupplierConfirmed = 'supplier_confirmed';
    case InPreparation     = 'in_preparation';
    case GoodsReady        = 'goods_ready';
    case AwaitingShipment  = 'awaiting_shipment';
    case Shipped           = 'shipped';
    case Issue             = 'issue';

    public function isBefore(self $other): bool
    {
        return $this->rank() < $other->rank();
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending           => 'En attente',
            self::SupplierPayment   => 'Paiement du fournisseur',
            self::SupplierConfirmed => 'Commande confirmée',
            self::InPreparation     => 'En préparation',
            self::GoodsReady        => 'Marchandise prête',
            self::AwaitingShipment  => "En attente d'expédition",
            self::Shipped           => 'Expédiée',
            self::Issue             => 'Difficulté signalée',
        };
    }

    private function rank(): int
    {
        return array_search($this, self::cases(), true);
    }
}
