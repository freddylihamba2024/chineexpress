<?php

namespace App\Modules\ProductImports\Enums;

/** Valeurs de catalog_import_jobs.status. */
enum ImportStatus: string
{
    case Queued      = 'queued';
    case Processing  = 'processing';
    case NeedsReview = 'needs_review';
    case Completed   = 'completed';
    case Failed      = 'failed';
}
