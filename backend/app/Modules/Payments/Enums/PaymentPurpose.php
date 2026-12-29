<?php

namespace App\Modules\Payments\Enums;

/** Valeurs de payments.purpose : le transport international se paie à part. */
enum PaymentPurpose: string
{
    case Merchandise = 'merchandise';
    case Shipping    = 'shipping';
}
