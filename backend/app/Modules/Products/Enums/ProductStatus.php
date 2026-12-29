<?php

namespace App\Modules\Products\Enums;

/** Valeurs de products.publication_status. */
enum ProductStatus: string
{
    case Draft         = 'draft';
    case PendingReview = 'pending_review';
    case Published     = 'published';
    case Rejected      = 'rejected';
    case Archived      = 'archived';

    public function canBecome(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Draft                    => [self::PendingReview, self::Published, self::Archived],
            self::PendingReview            => [self::Published, self::Rejected, self::Draft],
            self::Published                => [self::Archived, self::Draft],
            self::Rejected, self::Archived => [self::Draft],
        }, true);
    }

    /** Publier ou refuser demande la permission de validation. */
    public function needsValidation(): bool
    {
        return in_array($this, [self::Published, self::Rejected], true);
    }
}
