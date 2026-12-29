<?php

namespace App\Modules\Customers\DTO;

use App\Libraries\Cast;
use App\OpenApi\Shape;

#[Shape('Address', [
    'id' => 'int', 'label' => 'string?', 'recipient_name' => 'string', 'recipient_phone' => 'string', 'address_line1' => 'string',
    'address_line2' => 'string?', 'landmark' => 'string?', 'postal_code' => 'string?', 'country_id' => 'int', 'country' => 'string',
    'province_id' => 'int?', 'province' => 'string?', 'city_id' => 'int?', 'city' => 'string?', 'address_type' => 'string', 'is_default' => 'bool',
])]
final class AddressData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function from(array $row): array
    {
        return [
            'id'              => (int) $row['id'],
            'label'           => $row['label'],
            'recipient_name'  => $row['recipient_name'],
            'recipient_phone' => $row['recipient_phone'],
            'address_line1'   => $row['address_line1'],
            'address_line2'   => $row['address_line2'],
            'landmark'        => $row['landmark'],
            'postal_code'     => $row['postal_code'],
            'country_id'      => (int) $row['country_id'],
            'country'         => $row['country'],
            'province_id'     => Cast::int($row['province_id']),
            'province'        => $row['province'],
            'city_id'         => Cast::int($row['city_id']),
            'city'            => $row['city'],
            'address_type'    => $row['address_type'],
            'is_default'      => (bool) $row['is_default'],
        ];
    }
}
