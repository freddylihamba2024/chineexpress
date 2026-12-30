<?php

namespace App\Modules\Administration\Enums;

/** Paramètres connus de l'application. Une clé absente de cette liste est refusée. */
enum Setting: string
{
    case CompanyContact            = 'company.contact';
    case CompanyLegal              = 'company.legal';
    case PaymentInstructions       = 'payments.instructions';
    case Deposit                   = 'payments.deposit';
    case ServiceFee                = 'quotes.service_fee';
    case OrderMinimum              = 'orders.minimum';
    case QuoteValidityDays         = 'quotes.validity_days';
    case TransportPaidBeforeHandover = 'logistics.transport_paid_before_handover';
    case FreightRates              = 'freight.rates';
    case ImportPricing             = 'imports.pricing';

    public function description(): string
    {
        return match ($this) {
            self::CompanyContact              => 'Téléphone, WhatsApp, e-mail et adresse affichés aux visiteurs',
            self::CompanyLegal                => "Nom et numéros légaux de l'entreprise, imprimés sur les devis, factures et reçus",
            self::PaymentInstructions         => 'Numéros et comptes où les clients envoient leurs paiements',
            self::Deposit                     => "Acompte minimum accepté sur la marchandise et les frais pour lancer l'achat",
            self::ServiceFee                  => 'Frais de service prévus dans un devis : pourcentage de la marchandise et minimum en USD',
            self::OrderMinimum                => 'Montant minimum de marchandise par commande, en USD',
            self::QuoteValidityDays           => "Durée de validité proposée pour un devis, en jours",
            self::TransportPaidBeforeHandover => 'Exiger le paiement du transport avant de remettre la marchandise',
            self::FreightRates                => 'Tarifs du calculateur de fret, en USD',
            self::ImportPricing               => "Marge, arrondi et suivi du taux pour le prix de vente proposé à l'import d'un produit",
        };
    }

    public function isPublic(): bool
    {
        return in_array($this, [self::CompanyContact, self::OrderMinimum], true);
    }

    public function default(): mixed
    {
        return match ($this) {
            self::CompanyContact              => ['phone' => null, 'whatsapp' => null, 'email' => null, 'address' => null],
            self::CompanyLegal                => ['name' => null, 'rccm' => null, 'national_id' => null, 'tax_number' => null],
            self::PaymentInstructions, self::FreightRates => [],
            // Désactivé : la totalité est demandée avant l'achat en Chine.
            self::Deposit                     => ['enabled' => false, 'percent' => 50, 'message' => null],
            // À zéro : aucune règle tant que le super administrateur ne l'a pas fixée.
            self::ServiceFee                  => ['percent' => '0', 'minimum' => '0'],
            self::OrderMinimum                => '0',
            self::QuoteValidityDays           => 3,
            self::TransportPaidBeforeHandover => true,
            self::ImportPricing               => ['margin_percent' => '30', 'rounding' => '0.05', 'categories' => [], 'auto_rate' => true],
        };
    }
}
