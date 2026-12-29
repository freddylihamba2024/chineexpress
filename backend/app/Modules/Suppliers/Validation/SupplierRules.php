<?php

namespace App\Modules\Suppliers\Validation;

final class SupplierRules
{
    private const MAIN = [
        'name'          => ['label' => 'nom', 'rules' => 'required|string|max_length[200]'],
        'supplier_type' => ['label' => 'type', 'rules' => 'permit_empty|string|in_list[manufacturer,trading_company,wholesaler,other]'],
        'city'          => ['label' => 'ville', 'rules' => 'permit_empty|string|max_length[120]'],
        'profile_url'   => ['label' => 'lien du profil', 'rules' => 'permit_empty|string|max_length[1500]|http_url'],
        'notes'         => ['label' => 'notes', 'rules' => 'permit_empty|string|max_length[5000]'],
    ];

    public const SAVE = self::MAIN + [
        'country_id'           => ['label' => 'pays (Chine par défaut)', 'rules' => 'permit_empty|is_natural_no_zero'],
        'website_url'          => ['label' => 'site', 'rules' => 'permit_empty|string|max_length[1000]|http_url'],
        'external_supplier_id' => ['label' => 'identifiant externe', 'rules' => 'permit_empty|string|max_length[160]'],
    ];

    /** Formulaire du partenaire Chine. */
    public const PROPOSE = self::MAIN;

    /** Le premier contact est le contact principal. */
    public const CONTACT = [
        'contact_name'     => ['label' => 'nom', 'rules' => 'permit_empty|string|max_length[160]'],
        'email'            => ['label' => 'e-mail', 'rules' => 'permit_empty|string|max_length[190]|valid_email'],
        'phone'            => ['label' => 'téléphone', 'rules' => 'permit_empty|string|max_length[40]'],
        'messaging_app'    => ['label' => 'messagerie', 'rules' => 'permit_empty|string|max_length[40]'],
        'messaging_handle' => ['label' => 'identifiant de messagerie', 'rules' => 'permit_empty|string|max_length[160]'],
    ];

    public const STATUS = [
        'status' => ['label' => 'statut', 'rules' => 'required|string|in_list[active,inactive,blocked]'],
    ];

    public const VERIFICATION = [
        'verification_status' => ['label' => 'vérification', 'rules' => 'required|string|in_list[unverified,in_review,verified,rejected]'],
    ];

    public const PRODUCT = [
        'supplier_product_url' => ['label' => 'lien', 'rules' => 'permit_empty|string|max_length[1500]|http_url'],
        'supplier_sku'         => ['label' => 'référence', 'rules' => 'permit_empty|string|max_length[100]'],
        'current_unit_price'   => ['label' => 'prix unitaire', 'rules' => 'permit_empty|money'],
        'currency_code'        => ['label' => 'devise', 'rules' => 'permit_empty|string|in_list[CNY,USD]'],
        'moq'                  => ['label' => 'quantité minimale', 'rules' => 'permit_empty|is_natural_no_zero|less_than_equal_to[4000000000]'],
        'lead_time_days'       => ['label' => 'délai en jours', 'rules' => 'permit_empty|is_natural|less_than_equal_to[1000]'],
        'is_preferred'         => ['label' => 'fournisseur préféré', 'rules' => 'permit_empty|boolean'],
        'status'               => ['label' => 'statut', 'rules' => 'permit_empty|string|in_list[active,inactive,unverified]'],
    ];
}
