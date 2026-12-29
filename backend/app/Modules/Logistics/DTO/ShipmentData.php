<?php

namespace App\Modules\Logistics\DTO;

use App\Libraries\Cast;
use App\Modules\Logistics\Enums\DeliveryStatus;
use App\Modules\Logistics\Enums\ShipmentStatus;
use App\OpenApi\Shape;

#[Shape('ShipmentItem', [
    'id' => 'int', 'order_item_id' => 'int', 'product_name' => 'string', 'quantity' => 'int', 'package_count' => 'int', 'weight_kg' => 'string?', 'volume_m3' => 'string?',
])]
#[Shape('TrackingEvent', ['id' => 'int', 'status' => ShipmentStatus::class, 'location' => 'string?', 'description' => 'string?', 'event_at' => 'datetime'])]
#[Shape('Delivery', [
    'id' => 'int', 'status' => DeliveryStatus::class, 'agent_name' => 'string?', 'agent_phone' => 'string?', 'scheduled_at' => 'datetime?', 'delivered_at' => 'datetime?',
    'delivery_fee' => 'money?', 'currency_code' => 'string?', 'address' => 'Address?', 'confirmed_by_name' => 'string?', 'confirmation_type' => 'string?',
])]
#[Shape('StaffDelivery', ['notes' => 'string?', 'confirmation_notes' => 'string?', 'files' => 'File[]'], extends: 'Delivery')]
#[Shape('Shipment', [
    'id' => 'int', 'shipment_number' => 'string', 'status' => ShipmentStatus::class, 'transport_mode' => 'string', 'carrier' => 'string?', 'tracking_number' => 'string?',
    'package_count' => 'int', 'weight_kg' => 'string?', 'volume_m3' => 'string?', 'estimated_departure_at' => 'datetime?', 'departed_at' => 'datetime?',
    'estimated_arrival_at' => 'datetime?', 'arrived_at' => 'datetime?', 'created_at' => 'datetime',
])]
#[Shape('CustomerShipment', ['items' => 'ShipmentItem[]', 'events' => 'TrackingEvent[]', 'deliveries' => 'Delivery[]', 'files' => 'File[]'], extends: 'Shipment')]
#[Shape('StaffShipmentRow', [
    'order_id' => 'int', 'order_number' => 'string', 'customer_name' => 'string', 'shipping_partner_id' => 'int?', 'shipping_cost' => 'money?', 'currency_code' => 'string?',
], extends: 'Shipment')]
#[Shape('StaffShipment', [
    'group_id' => 'int?', 'items' => 'ShipmentItem[]', 'events' => 'TrackingEvent[]', 'deliveries' => 'StaffDelivery[]', 'files' => 'File[]',
], extends: 'StaffShipmentRow')]
final class ShipmentData
{
    /**
     * Vue du client : le coût payé au transporteur reste interne.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function row(array $row): array
    {
        return [
            'id'                     => (int) $row['id'],
            'shipment_number'        => $row['shipment_number'],
            'status'                 => $row['status'],
            'transport_mode'         => $row['transport_mode'],
            'carrier'                => $row['partner_name'],
            'tracking_number'        => $row['tracking_number'],
            'package_count'          => (int) $row['package_count'],
            'weight_kg'              => $row['weight_kg'],
            'volume_m3'              => $row['volume_m3'],
            'estimated_departure_at' => $row['estimated_departure_at'],
            'departed_at'            => $row['departed_at'],
            'estimated_arrival_at'   => $row['estimated_arrival_at'],
            'arrived_at'             => $row['arrived_at'],
            'created_at'             => $row['created_at'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function staffRow(array $row): array
    {
        return self::row($row) + [
            'order_id'            => (int) $row['order_id'],
            'order_number'        => $row['order_number'],
            'customer_name'       => Cast::name($row['first_name'], $row['last_name']),
            'shipping_partner_id' => Cast::int($row['shipping_partner_id']),
            'shipping_cost'       => $row['shipping_cost'],
            'currency_code'       => $row['currency_code'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function item(array $row): array
    {
        return [
            'id'            => (int) $row['id'],
            'order_item_id' => (int) $row['order_item_id'],
            'product_name'  => $row['product_name_snapshot'],
            'quantity'      => (int) $row['quantity'],
            'package_count' => (int) $row['package_count'],
            'weight_kg'     => $row['weight_kg'],
            'volume_m3'     => $row['volume_m3'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function event(array $row): array
    {
        return [
            'id'          => (int) $row['id'],
            'status'      => $row['status'],
            'location'    => $row['location'],
            'description' => $row['description'],
            'event_at'    => $row['event_at'],
        ];
    }

    /**
     * @param array<string, mixed>      $row
     * @param array<string, mixed>|null $address
     *
     * @return array<string, mixed>
     */
    public static function delivery(array $row, ?array $address): array
    {
        return [
            'id'                => (int) $row['id'],
            'status'            => $row['delivery_status'],
            'agent_name'        => $row['delivery_agent_name'],
            'agent_phone'       => $row['delivery_agent_phone'],
            'scheduled_at'      => $row['scheduled_at'],
            'delivered_at'      => $row['delivered_at'],
            'delivery_fee'      => $row['delivery_fee'],
            'currency_code'     => $row['currency_code'],
            'address'           => $address,
            'confirmed_by_name' => $row['confirmed_by_name'],
            'confirmation_type' => $row['confirmation_type'],
        ];
    }
}
