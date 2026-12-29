<?php

namespace App\Modules\Logistics\Enums;

/** Valeurs de shipment_groups.status. */
enum GroupStatus: string
{
    case Open      = 'open';
    case Closed    = 'closed';
    case Departed  = 'departed';
    case Arrived   = 'arrived';
    case Cancelled = 'cancelled';
}
