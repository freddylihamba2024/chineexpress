<?php

namespace App\Modules\Products\Validation;

final class ProductRules
{
    public const SAVE = [
        'name'              => ['label' => 'nom', 'rules' => 'required|string|max_length[200]'],
        'category_id'       => ['label' => 'catégorie', 'rules' => 'permit_empty|is_natural_no_zero'],
        'sku'               => ['label' => 'référence interne', 'rules' => 'permit_empty|string|max_length[80]'],
        'short_description' => ['label' => 'résumé', 'rules' => 'permit_empty|string|max_length[500]'],
        'description'       => ['label' => 'description', 'rules' => 'permit_empty|string|max_length[20000]'],
        'brand'             => ['label' => 'marque', 'rules' => 'permit_empty|string|max_length[120]'],
    ];

    public const STATUS = [
        'status' => ['label' => 'statut', 'rules' => 'required|string|in_list[draft,pending_review,published,rejected,archived]'],
    ];

    public const ATTRIBUTE = [
        'name'  => ['label' => 'caractéristique', 'rules' => 'required|string|max_length[100]'],
        'value' => ['label' => 'valeur', 'rules' => 'required|string|max_length[255]'],
    ];

    public const VARIANT = [
        'name'                   => ['label' => 'nom', 'rules' => 'required|string|max_length[160]'],
        'sku'                    => ['label' => 'référence', 'rules' => 'permit_empty|string|max_length[100]'],
        'attributes'             => ['label' => 'options', 'rules' => 'permit_empty|text_map'],
        'indicative_price'       => ['label' => 'prix indicatif (USD)', 'rules' => 'permit_empty|positive_money'],
        'minimum_order_quantity' => ['label' => 'quantité minimale', 'rules' => 'permit_empty|is_natural_no_zero|less_than_equal_to[4000000000]'],
        'weight_kg'              => ['label' => 'poids par pièce (kg)', 'rules' => 'permit_empty|positive_decimal[7,3]'],
        'is_active'              => ['label' => 'disponible', 'rules' => 'permit_empty|boolean'],
    ];

    /** Sans photo : retire celle des variantes. */
    public const VARIANT_IMAGE = [
        'image_id' => ['label' => 'photo', 'rules' => 'permit_empty|is_natural_no_zero'],
    ];

    public const VARIANT_ID = [
        'id' => ['label' => 'variante', 'rules' => 'required|is_natural_no_zero'],
    ];

    public const PRICE_TIER = [
        'min_quantity' => ['label' => 'à partir de', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[4000000000]'],
        'unit_price'   => ['label' => 'prix unitaire (USD)', 'rules' => 'required|positive_money'],
    ];

    public const IMAGE = [
        'alt_text'   => ['label' => 'description', 'rules' => 'permit_empty|string|max_length[255]'],
        'sort_order' => ['label' => 'ordre', 'rules' => 'permit_empty|is_natural|less_than_equal_to[1000]'],
        'is_primary' => ['label' => 'image principale', 'rules' => 'permit_empty|boolean'],
    ];

    public const IMAGE_ALT = [
        'alt_text' => self::IMAGE['alt_text'],
    ];

    public const SOURCE = [
        'source_url'             => ['label' => 'lien', 'rules' => 'required|string|max_length[1500]|http_url'],
        'external_product_id'    => ['label' => 'identifiant externe', 'rules' => 'permit_empty|string|max_length[160]'],
        'source_title'           => ['label' => "titre d'origine", 'rules' => 'permit_empty|string|max_length[500]'],
        'source_price'           => ['label' => "prix d'origine", 'rules' => 'permit_empty|money'],
        'source_currency'        => ['label' => 'devise', 'rules' => 'permit_empty|string|in_list[CNY,USD]'],
        'minimum_order_quantity' => ['label' => 'quantité minimale', 'rules' => 'permit_empty|is_natural_no_zero|less_than_equal_to[4000000000]'],
    ];
}
