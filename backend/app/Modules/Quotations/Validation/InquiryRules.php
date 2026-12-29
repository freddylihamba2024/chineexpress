<?php

namespace App\Modules\Quotations\Validation;

final class InquiryRules
{
    public const SUBMIT = [
        'title'                  => ['label' => 'titre', 'rules' => 'permit_empty|string|max_length[200]'],
        'message'                => ['label' => 'message', 'rules' => 'permit_empty|string|max_length[5000]'],
        'preferred_currency'     => ['label' => 'devise', 'rules' => 'permit_empty|string|in_list[USD,CDF]'],
        'destination_address_id' => ['label' => 'adresse', 'rules' => 'permit_empty|is_natural_no_zero'],
    ];

    /** Produit du catalogue, lien externe ou description libre : au moins un des trois. */
    public const ITEM = [
        'product_id'     => ['label' => 'produit', 'rules' => 'permit_empty|is_natural_no_zero'],
        'variant_id'     => ['label' => 'variante', 'rules' => 'permit_empty|is_natural_no_zero'],
        'product_name'   => ['label' => 'description du produit', 'rules' => 'permit_empty|string|max_length[250]'],
        'reference_url'  => ['label' => 'lien', 'rules' => 'permit_empty|string|max_length[1500]|http_url'],
        'quantity'       => ['label' => 'quantité', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[1000000]'],
        'specifications' => ['label' => 'caractéristiques', 'rules' => 'permit_empty|text_map'],
        'note'           => ['label' => 'remarque', 'rules' => 'permit_empty|string|max_length[2000]'],
    ];

    public const ASSIGN = [
        'assigned_to' => ['label' => 'commercial (vide : personne)', 'rules' => 'permit_empty|is_natural_no_zero'],
        'partner_id'  => ['label' => 'partenaire Chine (vide : personne)', 'rules' => 'permit_empty|is_natural_no_zero'],
    ];

    public const STATUS = [
        'status' => ['label' => 'statut', 'rules' => 'required|string|in_list[under_review,supplier_search,rejected,cancelled]'],
        'reason' => ['label' => 'motif communiqué au client', 'rules' => 'permit_empty|string|max_length[1000]'],
    ];

    public const ISSUE = [
        'message' => ['label' => 'difficulté', 'rules' => 'required|string|max_length[2000]'],
    ];

    public const SUPPLIER_QUOTE = [
        'inquiry_item_id'    => ['label' => 'article', 'rules' => 'required|is_natural_no_zero'],
        'supplier_id'        => ['label' => 'fournisseur', 'rules' => 'required|is_natural_no_zero'],
        'quantity'           => ['label' => 'quantité', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[1000000]'],
        'unit_price'         => ['label' => 'prix unitaire', 'rules' => 'required|positive_money'],
        'currency_code'      => ['label' => 'devise', 'rules' => 'required|string|in_list[CNY,USD]'],
        'moq'                => ['label' => 'quantité minimale', 'rules' => 'permit_empty|is_natural_no_zero|less_than_equal_to[4000000000]'],
        'production_days'    => ['label' => 'délai de production', 'rules' => 'permit_empty|is_natural|less_than_equal_to[1000]'],
        'valid_until'        => ['label' => 'validité', 'rules' => 'permit_empty|iso_date'],
        'supplier_reference' => ['label' => 'référence', 'rules' => 'permit_empty|string|max_length[160]'],
        'notes'              => ['label' => 'notes', 'rules' => 'permit_empty|string|max_length[5000]'],
    ];

    public const SUPPLIER_QUOTE_STATUS = [
        'status' => ['label' => 'décision', 'rules' => 'required|string|in_list[selected,rejected]'],
    ];
}
