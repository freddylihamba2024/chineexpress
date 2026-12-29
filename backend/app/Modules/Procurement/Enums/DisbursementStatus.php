<?php

namespace App\Modules\Procurement\Enums;

/** Valeurs de supplier_disbursements.status. */
enum DisbursementStatus: string
{
    case Pending    = 'pending';
    case Processing = 'processing';
    case Successful = 'successful';
    case Failed     = 'failed';
    case Reversed   = 'reversed';

    public function canBecome(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Pending    => [self::Processing, self::Successful, self::Failed],
            self::Processing => [self::Successful, self::Failed],
            self::Successful => [self::Reversed],
            default          => [],
        }, true);
    }
}
