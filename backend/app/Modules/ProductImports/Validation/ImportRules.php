<?php

namespace App\Modules\ProductImports\Validation;

use App\Modules\Products\Validation\ProductRules;

final class ImportRules
{
    public const SUBMIT = [
        'source_url' => ProductRules::SOURCE['source_url'],
    ];

    /** Page lue par l'extension du navigateur. */
    public const CAPTURE = self::SUBMIT + [
        'title'                  => ['label' => 'titre', 'rules' => 'required|string|max_length[500]'],
        'minimum_order_quantity' => ProductRules::SOURCE['minimum_order_quantity'],
        'weight'                 => ['label' => 'poids', 'rules' => 'permit_empty|string|max_length[60]'],
        'supplier'               => ['label' => 'fournisseur', 'rules' => 'permit_empty|string|max_length[200]'],
        // Remplis seulement par l'import d'un fichier CSV, et proposés à la relecture.
        'origin'                 => ['label' => 'origine', 'rules' => 'permit_empty|string|in_list[csv]'],
        'category_id'            => ProductRules::SAVE['category_id'],
        'description'            => ProductRules::SAVE['description'],
    ];

    public const TIER = [
        'min_quantity' => ['label' => 'à partir de', 'rules' => 'permit_empty|is_natural_no_zero|less_than_equal_to[4000000000]'],
        'price'        => ['label' => 'prix du fournisseur', 'rules' => 'required|positive_decimal[12,4]'],
        'currency'     => ['label' => 'devise', 'rules' => 'permit_empty|string|regex_match[/^[A-Z]{3}$/]'],
    ];

    public const IMAGE = [
        'url' => ['label' => "adresse de l'image", 'rules' => 'required|string|max_length[1000]|http_url'],
    ];

    public const OPTION = [
        'name'      => ['label' => 'option', 'rules' => 'required|string|max_length[100]'],
        'value'     => ['label' => 'valeur', 'rules' => 'required|string|max_length[160]'],
        'image_url' => ['label' => "adresse de l'image", 'rules' => 'permit_empty|string|max_length[1000]|http_url'],
    ];

    public const CAPTURE_LISTS = ['images?' => self::IMAGE, 'tiers?' => self::TIER, 'options?' => self::OPTION, 'attributes?' => ProductRules::ATTRIBUTE];

    public const MARGIN = [
        'margin_percent' => ['label' => 'marge (%)', 'rules' => 'permit_empty|money|less_than_equal_to[1000]'],
        'category_id'    => ProductRules::SAVE['category_id'],
    ];

    /** Fiche relue par l'équipe, dans la langue des clients. */
    public const CONFIRM = ProductRules::SAVE + [
        'minimum_order_quantity' => ProductRules::VARIANT['minimum_order_quantity'],
        'weight_kg'              => ProductRules::VARIANT['weight_kg'],
        'publish'                => ['label' => 'publier', 'rules' => 'permit_empty|boolean'],
    ];

    public const CONFIRM_LISTS = [
        'images?'     => self::IMAGE,
        'variants?'   => ['name' => ProductRules::VARIANT['name'], 'image_url' => self::OPTION['image_url']],
        'tiers?'      => ProductRules::PRICE_TIER,
        'attributes?' => ProductRules::ATTRIBUTE,
    ];

    public const REJECT = [
        'reason' => ['label' => 'motif', 'rules' => 'required|string|max_length[1000]'],
    ];
}
