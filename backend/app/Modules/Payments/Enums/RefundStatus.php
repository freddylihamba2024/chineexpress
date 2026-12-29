<?php

namespace App\Modules\Payments\Enums;

/** Valeurs de refunds.status. */
enum RefundStatus: string
{
    case Requested  = 'requested';
    case Approved   = 'approved';
    case Processing = 'processing';
    case Completed  = 'completed';
    case Rejected   = 'rejected';
    case Failed     = 'failed';

    public function canBecome(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Requested  => [self::Approved, self::Rejected],
            self::Approved   => [self::Processing, self::Completed, self::Failed],
            self::Processing => [self::Completed, self::Failed],
            default          => [],
        }, true);
    }
}
