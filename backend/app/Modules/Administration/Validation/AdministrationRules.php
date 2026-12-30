<?php

namespace App\Modules\Administration\Validation;

final class AdministrationRules
{
    public const EXCHANGE_RATE = [
        'quote_currency' => ['label' => 'devise (1 USD = …)', 'rules' => 'required|string|in_list[CDF,CNY]'],
        'rate'           => ['label' => 'taux', 'rules' => 'required|positive_decimal[8,8]'],
        'effective_at'   => ['label' => "date d'effet", 'rules' => 'permit_empty|iso_date'],
        'source'         => ['label' => 'source', 'rules' => 'permit_empty|string|max_length[120]'],
    ];

    public const PROVINCE = [
        'country_id' => ['label' => 'pays', 'rules' => 'required|is_natural_no_zero'],
        'name'       => ['label' => 'nom', 'rules' => 'required|string|max_length[120]'],
    ];

    public const CITY = self::PROVINCE + [
        'province_id' => ['label' => 'province', 'rules' => 'permit_empty|is_natural_no_zero'],
    ];

    public const CONTACT = [
        'phone'    => ['label' => 'téléphone', 'rules' => 'permit_empty|string|max_length[30]'],
        'whatsapp' => ['label' => 'WhatsApp', 'rules' => 'permit_empty|string|max_length[30]'],
        'email'    => ['label' => 'e-mail', 'rules' => 'permit_empty|string|max_length[190]|valid_email'],
        'address'  => ['label' => 'adresse', 'rules' => 'permit_empty|string|max_length[255]'],
    ];

    public const LEGAL = [
        'name'        => ['label' => 'nom officiel', 'rules' => 'permit_empty|string|max_length[150]'],
        'rccm'        => ['label' => 'RCCM', 'rules' => 'permit_empty|string|max_length[60]'],
        'national_id' => ['label' => 'identification nationale', 'rules' => 'permit_empty|string|max_length[60]'],
        'tax_number'  => ['label' => 'numéro impôt', 'rules' => 'permit_empty|string|max_length[60]'],
    ];

    public const PAYMENT_INSTRUCTION = [
        'payment_method' => ['label' => 'moyen de paiement', 'rules' => 'required|string|in_list[MOBILE_MONEY,BANK_TRANSFER,CASH,OTHER]'],
        'label'          => ['label' => 'libellé', 'rules' => 'required|string|max_length[100]'],
        'details'        => ['label' => 'numéro ou compte', 'rules' => 'required|string|max_length[500]'],
    ];

    public const VALIDITY_DAYS = [
        'days' => ['label' => 'jours', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[90]'],
    ];

    public const DEPOSIT = [
        'enabled' => ['label' => "accepter un acompte", 'rules' => 'required|boolean'],
        'percent' => ['label' => 'acompte minimum (%)', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[99]'],
        'message' => ['label' => 'message affiché au client', 'rules' => 'permit_empty|string|max_length[500]'],
    ];

    public const SERVICE_FEE = [
        'percent' => ['label' => 'pourcentage de la marchandise', 'rules' => 'required|money|less_than_equal_to[100]'],
        'minimum' => ['label' => 'minimum (USD)', 'rules' => 'required|money'],
    ];

    public const ORDER_MINIMUM = [
        'amount' => ['label' => 'minimum de marchandise (USD)', 'rules' => 'required|money'],
    ];

    public const TRANSPORT_FIRST = [
        'required' => ['label' => 'exiger le paiement', 'rules' => 'required|boolean'],
    ];

    public const IMPORT_PRICING = [
        'margin_percent' => ['label' => 'marge (%)', 'rules' => 'required|money|less_than_equal_to[1000]'],
        'rounding'       => ['label' => 'arrondi (USD)', 'rules' => 'required|string|in_list[0.01,0.05,0.10,0.50,1.00]'],
        'auto_rate'      => ['label' => 'suivre le taux du jour', 'rules' => 'required|boolean'],
    ];

    public const CATEGORY_MARGIN = [
        'category_id'    => ['label' => 'catégorie', 'rules' => 'required|is_natural_no_zero'],
        'margin_percent' => self::IMPORT_PRICING['margin_percent'],
    ];

    /** Prix par kilogramme ou par mètre cube. */
    public const FREIGHT_RATE = [
        'transport_mode' => ['label' => 'mode', 'rules' => 'required|string|in_list[air,sea,road,multimodal]'],
        'destination'    => ['label' => 'destination', 'rules' => 'required|string|max_length[120]'],
        'goods_category' => ['label' => 'catégorie de marchandise', 'rules' => 'required|string|max_length[120]'],
        'unit'           => ['label' => 'unité', 'rules' => 'required|string|in_list[kg,m3]'],
        'unit_price'     => ['label' => 'prix par unité (USD)', 'rules' => 'required|positive_money'],
        'minimum_price'  => ['label' => 'prix minimum (USD)', 'rules' => 'permit_empty|money'],
        'days_min'       => ['label' => 'délai minimum', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[365]'],
        'days_max'       => ['label' => 'délai maximum', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[365]'],
    ];
}
