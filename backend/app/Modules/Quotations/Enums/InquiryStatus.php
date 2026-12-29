<?php

namespace App\Modules\Quotations\Enums;

/** Valeurs de inquiries.status. */
enum InquiryStatus: string
{
    case Submitted      = 'submitted';
    case UnderReview    = 'under_review';
    case SupplierSearch = 'supplier_search';
    case Quoted         = 'quoted';
    case Accepted       = 'accepted';
    case Rejected       = 'rejected';
    case Cancelled      = 'cancelled';
    case Converted      = 'converted';

    /** Le dossier peut encore évoluer. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Submitted, self::UnderReview, self::SupplierSearch, self::Quoted], true);
    }

    /** Étapes que l'équipe peut fixer à la main ; les autres découlent d'un devis. */
    public function isManual(): bool
    {
        return in_array($this, [self::UnderReview, self::SupplierSearch, self::Rejected, self::Cancelled], true);
    }
}
