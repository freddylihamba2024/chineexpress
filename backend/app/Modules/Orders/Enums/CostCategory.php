<?php

namespace App\Modules\Orders\Enums;

/** Valeurs de order_costs.category : coûts que ni les achats ni les expéditions n'enregistrent. */
enum CostCategory: string
{
    case PaymentFee        = 'payment_fee';
    case PartnerCommission = 'partner_commission';
    case LocalDelivery     = 'local_delivery';
    /** Transport international absent de l'expédition, qui ne se modifie plus une fois livrée. */
    case Transport         = 'transport';
    case Customs           = 'customs';
    case Loss              = 'loss';
    case Other             = 'other';
}
