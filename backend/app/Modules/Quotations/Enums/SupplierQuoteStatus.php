<?php

namespace App\Modules\Quotations\Enums;

/** Valeurs de supplier_quotes.status. */
enum SupplierQuoteStatus: string
{
    case Received = 'received';
    case Selected = 'selected';
    case Rejected = 'rejected';
    case Expired  = 'expired';
}
