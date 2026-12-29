<?php

namespace App\Modules\Procurement\Enums;

/** Valeurs de purchase_orders.status : l'engagement et son règlement, gérés par la RDC. */
enum PurchaseStatus: string
{
    case Draft           = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved        = 'approved';
    case Sent            = 'sent';
    case PartiallyPaid   = 'partially_paid';
    case Paid            = 'paid';
    case InProgress      = 'in_progress';
    case Received        = 'received';
    case Cancelled       = 'cancelled';

    /** Changements faits à la main ; partially_paid et paid découlent des décaissements. */
    public function canBecome(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Draft           => [self::PendingApproval, self::Cancelled],
            self::PendingApproval => [self::Draft, self::Approved, self::Cancelled],
            self::Approved        => [self::Sent, self::InProgress, self::Cancelled],
            self::Sent, self::PartiallyPaid, self::Paid => [self::InProgress, self::Received, self::Cancelled],
            self::InProgress      => [self::Received, self::Cancelled],
            default               => [],
        }, true);
    }

    /** L'entreprise s'est engagée : le partenaire voit l'achat et l'argent peut sortir. */
    public function isEngaged(): bool
    {
        return ! in_array($this, [self::Draft, self::PendingApproval, self::Cancelled], true);
    }

    /** Approuver un achat, ou annuler un achat approuvé, demande la permission de validation. */
    public function requiresValidation(self $next): bool
    {
        return $next === self::Approved || ($next === self::Cancelled && $this->isEngaged());
    }
}
