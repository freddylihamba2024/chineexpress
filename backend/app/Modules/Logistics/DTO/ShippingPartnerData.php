<?php

namespace App\Modules\Logistics\DTO;

use App\OpenApi\Shape;

#[Shape('ShippingPartner', [
    'id' => 'int', 'name' => 'string', 'service_type' => 'string', 'contact_name' => 'string?', 'email' => 'string?', 'phone' => 'string?',
    'website_url' => 'string?', 'status' => 'string', 'notes' => 'string?',
])]
final class ShippingPartnerData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function from(array $row): array
    {
        return [
            'id'           => (int) $row['id'],
            'name'         => $row['name'],
            'service_type' => $row['service_type'],
            'contact_name' => $row['contact_name'],
            'email'        => $row['email'],
            'phone'        => $row['phone'],
            'website_url'  => $row['website_url'],
            'status'       => $row['status'],
            'notes'        => $row['notes'],
        ];
    }
}
