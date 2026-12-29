<?php

namespace App\Modules\Logistics\DTO;

use App\Libraries\Cast;
use App\Modules\Logistics\Enums\GroupStatus;
use App\OpenApi\Shape;

#[Shape('ShipmentGroupRow', [
    'id' => 'int', 'group_number' => 'string', 'status' => GroupStatus::class, 'transport_mode' => 'string', 'shipping_partner_id' => 'int?', 'carrier' => 'string?',
    'shipment_count' => 'int', 'weight_kg' => 'string?', 'volume_m3' => 'string?', 'total_cost' => 'money?', 'currency_code' => 'string', 'closes_at' => 'datetime?',
    'departed_at' => 'datetime?', 'arrived_at' => 'datetime?', 'notes' => 'string?', 'created_at' => 'datetime',
])]
#[Shape('ShipmentGroupMember', [
    'shipment_id' => 'int', 'shipment_number' => 'string', 'order_id' => 'int', 'order_number' => 'string', 'customer_name' => 'string', 'package_count' => 'int',
    'weight_kg' => 'string?', 'volume_m3' => 'string?', 'cost_share' => 'money?',
])]
#[Shape('ShipmentGroup', ['shipments' => 'ShipmentGroupMember[]'], extends: 'ShipmentGroupRow')]
final class ShipmentGroupData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function row(array $row): array
    {
        return [
            'id'                  => (int) $row['id'],
            'group_number'        => $row['group_number'],
            'status'              => $row['status'],
            'transport_mode'      => $row['transport_mode'],
            'shipping_partner_id' => Cast::int($row['shipping_partner_id']),
            'carrier'             => $row['partner_name'],
            'shipment_count'      => (int) $row['shipment_count'],
            'weight_kg'           => $row['weight_kg'],
            'volume_m3'           => $row['volume_m3'],
            'total_cost'          => $row['total_cost'],
            'currency_code'       => $row['currency_code'],
            'closes_at'           => $row['closes_at'],
            'departed_at'         => $row['departed_at'],
            'arrived_at'          => $row['arrived_at'],
            'notes'               => $row['notes'],
            'created_at'          => $row['created_at'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function member(array $row): array
    {
        return [
            'shipment_id'     => (int) $row['shipment_id'],
            'shipment_number' => $row['shipment_number'],
            'order_id'        => (int) $row['order_id'],
            'order_number'    => $row['order_number'],
            'customer_name'   => Cast::name($row['first_name'], $row['last_name']),
            'package_count'   => (int) $row['package_count'],
            'weight_kg'       => $row['weight_kg'],
            'volume_m3'       => $row['volume_m3'],
            'cost_share'      => $row['cost_share'],
        ];
    }
}
