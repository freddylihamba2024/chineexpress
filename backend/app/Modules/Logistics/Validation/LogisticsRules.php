<?php

namespace App\Modules\Logistics\Validation;

final class LogisticsRules
{
    public const SHIPPING_PARTNER = [
        'name'         => ['label' => 'nom', 'rules' => 'required|string|max_length[180]'],
        'service_type' => ['label' => 'service', 'rules' => 'permit_empty|string|in_list[air,sea,road,multimodal,other]'],
        'contact_name' => ['label' => 'contact', 'rules' => 'permit_empty|string|max_length[160]'],
        'email'        => ['label' => 'e-mail', 'rules' => 'permit_empty|string|max_length[190]|valid_email'],
        'phone'        => ['label' => 'téléphone', 'rules' => 'permit_empty|string|max_length[40]'],
        'website_url'  => ['label' => 'site', 'rules' => 'permit_empty|string|max_length[500]|http_url'],
        'status'       => ['label' => 'statut', 'rules' => 'permit_empty|string|in_list[active,inactive]'],
        'notes'        => ['label' => 'notes', 'rules' => 'permit_empty|string|max_length[5000]'],
    ];

    public const SHIPMENT = [
        'shipping_partner_id'    => ['label' => 'transporteur', 'rules' => 'permit_empty|is_natural_no_zero'],
        'transport_mode'         => ['label' => 'mode', 'rules' => 'required|string|in_list[air,sea,road,multimodal,other]'],
        'tracking_number'        => ['label' => 'numéro de suivi', 'rules' => 'permit_empty|string|max_length[160]'],
        'shipping_cost'          => ['label' => 'coût payé au transporteur', 'rules' => 'permit_empty|money'],
        'currency_code'          => ['label' => 'devise du coût', 'rules' => 'permit_empty|string|in_list[USD,CNY,CDF]'],
        'estimated_departure_at' => ['label' => 'départ prévu', 'rules' => 'permit_empty|iso_date'],
        'estimated_arrival_at'   => ['label' => 'arrivée prévue', 'rules' => 'permit_empty|iso_date'],
    ];

    public const SHIPMENT_ITEM = [
        'order_item_id' => ['label' => 'article de la commande', 'rules' => 'required|is_natural_no_zero'],
        'quantity'      => ['label' => 'quantité', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[1000000]'],
        'package_count' => ['label' => 'nombre de colis', 'rules' => 'permit_empty|is_natural_no_zero|less_than_equal_to[1000000]'],
        'weight_kg'     => ['label' => 'poids total en kg', 'rules' => 'permit_empty|positive_decimal[7,3]'],
        'volume_m3'     => ['label' => 'volume total en m³', 'rules' => 'permit_empty|positive_decimal[6,4]'],
    ];

    public const EVENT = [
        'status'      => ['label' => 'étape', 'rules' => 'required|string|in_list[picked_up,in_transit,customs,arrived,out_for_delivery,delivered,exception,cancelled]'],
        'location'    => ['label' => 'lieu', 'rules' => 'permit_empty|string|max_length[180]'],
        'description' => ['label' => 'description visible par le client', 'rules' => 'permit_empty|string|max_length[1000]'],
        'event_at'    => ['label' => 'date', 'rules' => 'permit_empty|iso_date'],
    ];

    public const FILE = [
        'visible_to_customer' => ['label' => 'visible par le client', 'rules' => 'permit_empty|boolean'],
    ];

    public const DELIVERY = [
        'address_id'   => ['label' => 'adresse (vide : celle de la commande)', 'rules' => 'permit_empty|is_natural_no_zero'],
        'agent_name'   => ['label' => 'livreur', 'rules' => 'permit_empty|string|max_length[160]'],
        'agent_phone'  => ['label' => 'téléphone du livreur', 'rules' => 'permit_empty|string|max_length[40]'],
        'scheduled_at' => ['label' => 'date prévue', 'rules' => 'permit_empty|iso_date'],
        'delivery_fee' => ['label' => 'frais de livraison en USD', 'rules' => 'permit_empty|money'],
        'notes'        => ['label' => 'notes internes', 'rules' => 'permit_empty|string|max_length[5000]'],
    ];

    public const DELIVERY_STATUS = [
        'status'       => ['label' => 'statut', 'rules' => 'required|string|in_list[scheduled,out_for_delivery,failed,returned]'],
        'scheduled_at' => ['label' => 'date prévue', 'rules' => 'permit_empty|iso_date'],
        'notes'        => ['label' => 'notes internes', 'rules' => 'permit_empty|string|max_length[5000]'],
    ];

    public const CONFIRMATION = [
        'confirmed_by_name' => ['label' => 'reçu par', 'rules' => 'required|string|max_length[160]'],
        'confirmation_type' => ['label' => 'type de preuve', 'rules' => 'required|string|in_list[signature,photo,staff_confirmation,other]'],
        'notes'             => ['label' => 'notes', 'rules' => 'permit_empty|string|max_length[1000]'],
    ];

    public const GROUP = [
        'transport_mode'      => ['label' => 'mode', 'rules' => 'required|string|in_list[air,sea,road,multimodal]'],
        'shipping_partner_id' => ['label' => 'transporteur', 'rules' => 'permit_empty|is_natural_no_zero'],
        'closes_at'           => ['label' => 'date limite', 'rules' => 'permit_empty|iso_date'],
        'notes'               => ['label' => 'notes', 'rules' => 'permit_empty|string|max_length[5000]'],
    ];

    public const GROUP_CLOSE = [
        'total_cost' => ['label' => 'coût total en USD', 'rules' => 'required|positive_money'],
    ];

    public const GROUP_STATUS = [
        'status'   => ['label' => 'statut', 'rules' => 'required|string|in_list[departed,arrived]'],
        'location' => ['label' => 'lieu', 'rules' => 'permit_empty|string|max_length[180]'],
    ];

    public const ESTIMATE = [
        'weight_kg'      => ['label' => 'poids en kg', 'rules' => 'permit_empty|positive_decimal[7,3]'],
        'volume_m3'      => ['label' => 'volume en m³', 'rules' => 'permit_empty|positive_decimal[6,4]'],
        'transport_mode' => ['label' => 'mode', 'rules' => 'permit_empty|string|in_list[air,sea,road,multimodal]'],
        'destination'    => ['label' => 'destination', 'rules' => 'permit_empty|string|max_length[120]'],
        'goods_category' => ['label' => 'catégorie', 'rules' => 'permit_empty|string|max_length[120]'],
    ];
}
