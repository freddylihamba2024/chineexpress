<?php

namespace App\Modules\Quotations\Validation;

final class QuoteRules
{
    /** Montants en USD. Le transport estimé est affiché à part et n'entre pas dans le total. */
    public const SAVE = [
        'service_fee'          => ['label' => 'frais de service', 'rules' => 'permit_empty|money'],
        'fee_reason'           => ['label' => 'motif de la réduction', 'rules' => 'permit_empty|string|max_length[500]'],
        'other_fees'           => ['label' => 'frais complémentaires', 'rules' => 'permit_empty|money'],
        'shipping_estimate'    => ['label' => 'transport estimé', 'rules' => 'permit_empty|money'],
        'payment_terms'        => ['label' => 'conditions de paiement', 'rules' => 'permit_empty|string|max_length[500]'],
        'terms'                => ['label' => 'conditions', 'rules' => 'permit_empty|string|max_length[5000]'],
        'estimated_delay_days' => ['label' => 'délai estimé en jours', 'rules' => 'permit_empty|is_natural_no_zero|less_than_equal_to[1000]'],
        'valid_until'          => ['label' => 'validité', 'rules' => 'permit_empty|iso_date'],
    ];

    public const DRAFT = ['inquiry_id' => ['label' => 'demande', 'rules' => 'required|is_natural_no_zero']] + self::SAVE;

    public const ITEM = [
        'inquiry_item_id'   => ['label' => 'article demandé', 'rules' => 'required|is_natural_no_zero'],
        'supplier_quote_id' => ['label' => 'proposition fournisseur', 'rules' => 'permit_empty|is_natural_no_zero'],
        'description'       => ['label' => 'description', 'rules' => 'permit_empty|string|max_length[500]'],
        'quantity'          => ['label' => 'quantité', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[1000000]'],
        'unit_price'        => ['label' => 'prix unitaire', 'rules' => 'required|positive_money'],
    ];

    public const ACCEPT = [
        'delivery_address_id' => ['label' => 'adresse de livraison', 'rules' => 'required|is_natural_no_zero'],
        'note'                => ['label' => 'remarque', 'rules' => 'permit_empty|string|max_length[2000]'],
    ];

    public const REJECT = [
        'reason'         => ['label' => 'motif', 'rules' => 'permit_empty|string|max_length[2000]'],
        'wants_revision' => ['label' => 'demander un nouveau devis', 'rules' => 'permit_empty|boolean'],
    ];
}
