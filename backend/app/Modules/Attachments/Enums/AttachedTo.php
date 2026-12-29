<?php

namespace App\Modules\Attachments\Enums;

/** Valeurs de attachments.entity_type. */
enum AttachedTo: string
{
    case Inquiry       = 'inquiry';
    case SupplierQuote = 'supplier_quote';
    case Payment       = 'payment';
    case Purchase      = 'purchase_order';
    case Disbursement  = 'supplier_disbursement';
    case Shipment      = 'shipment';
    case Delivery      = 'delivery';
    case Conversation  = 'conversation';

    /** Permission qui ouvre ces fichiers à l'équipe. */
    public function permission(): string
    {
        return match ($this) {
            self::Inquiry                      => 'inquiries.view',
            self::SupplierQuote                => 'supplier_quotes.view',
            self::Payment                      => 'payments.view',
            self::Purchase, self::Disbursement => 'purchases.view',
            self::Shipment, self::Delivery     => 'shipments.view',
            self::Conversation                 => 'support.view',
        };
    }
}
