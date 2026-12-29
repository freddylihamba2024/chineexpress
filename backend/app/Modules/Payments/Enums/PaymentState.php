<?php

namespace App\Modules\Payments\Enums;

/** Valeurs de payments.status. */
enum PaymentState: string
{
    case Initiated  = 'initiated';

    /** Déclaré, en attente de vérification par l'équipe. */
    case Pending    = 'pending';

    case Successful = 'successful';
    case Failed     = 'failed';
    case Cancelled  = 'cancelled';
    case Refunded   = 'refunded';
}
