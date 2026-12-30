<?php

namespace App\Modules\Orders\Validation;

final class OrderRules
{
    public const UPDATE = [
        'internal_note'       => ['label' => 'note interne', 'rules' => 'permit_empty|string|max_length[5000]'],
        'delivery_address_id' => ['label' => 'adresse de livraison (vide : inchangée)', 'rules' => 'permit_empty|is_natural_no_zero'],
    ];

    private const NOTE = [
        'note' => ['label' => 'note', 'rules' => 'permit_empty|string|max_length[1000]'],
    ];

    public const STATUS = [
        'status' => ['label' => 'statut', 'rules' => 'required|string|in_list[confirmed,procurement,in_production,ready_to_ship,shipping,arrived,delivery,completed,on_hold]'],
    ] + self::NOTE;

    public const RESUME = self::NOTE;

    public const CANCEL = [
        'reason' => ['label' => 'motif', 'rules' => 'required|string|max_length[1000]'],
    ];

    public const COST = [
        'category' => ['label' => 'type de coût', 'rules' => 'required|string|in_list[payment_fee,partner_commission,local_delivery,transport,customs,loss,other]'],
        'amount'   => ['label' => 'montant en USD', 'rules' => 'required|money'],
        'note'     => ['label' => 'note', 'rules' => 'permit_empty|string|max_length[255]'],
    ];

    public const SHIPPING = [
        'shipping_amount' => ['label' => 'prix du transport en USD', 'rules' => 'required|money'],
    ];
}
