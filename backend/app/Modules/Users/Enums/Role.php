<?php

namespace App\Modules\Users\Enums;

/** Codes de la table « roles ». */
enum Role: string
{
    case SuperAdmin       = 'SUPER_ADMIN';
    case Admin            = 'ADMIN';
    case SalesAgent       = 'SALES_AGENT';
    case ProcurementAgent = 'PROCUREMENT_AGENT';
    case LogisticsAgent   = 'LOGISTICS_AGENT';
    case ChinaPartner     = 'CHINA_PARTNER';
    case Customer         = 'CUSTOMER';
    case Supplier         = 'SUPPLIER';

    /** Rôles attribuables à un compte interne. */
    public function isStaff(): bool
    {
        return ! in_array($this, [self::Customer, self::Supplier], true);
    }

    /** Rôles que seul un super administrateur peut attribuer, retirer ou administrer. */
    public function isProtected(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Admin], true);
    }
}
