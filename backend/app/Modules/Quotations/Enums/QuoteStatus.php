<?php

namespace App\Modules\Quotations\Enums;

/** Valeurs de customer_quotes.status. */
enum QuoteStatus: string
{
    case Draft     = 'draft';
    case Sent      = 'sent';
    case Accepted  = 'accepted';
    case Rejected  = 'rejected';
    case Expired   = 'expired';
    case Withdrawn = 'withdrawn';
}
