<?php

namespace App\Modules\Customers\DTO;

use App\Libraries\Cast;
use App\OpenApi\Shape;

#[Shape('Company', ['company_name' => 'string?', 'rccm_number' => 'string?', 'tax_number' => 'string?'])]
#[Shape('CustomerSummary', [
    'id' => 'int', 'name' => 'string', 'company_name' => 'string?', 'account_type' => 'string', 'phone' => 'string', 'phone_verified' => 'bool',
    'email' => 'string?', 'city' => 'string?', 'order_count' => 'int', 'status' => 'string', 'last_login_at' => 'datetime?', 'created_at' => 'datetime',
])]
#[Shape('CustomerActivity', ['inquiries' => 'int', 'orders' => 'int', 'amount_paid' => 'money', 'last_order_at' => 'datetime?'])]
#[Shape('Customer', ['profile' => 'User', 'company' => 'Company', 'addresses' => 'Address[]', 'activity' => 'CustomerActivity'])]
final class CustomerData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function summary(array $row): array
    {
        return [
            'id'             => (int) $row['id'],
            'name'           => Cast::name($row['first_name'], $row['last_name']),
            'company_name'   => $row['company_name'],
            'account_type'   => $row['account_type'],
            'phone'          => $row['phone'],
            'phone_verified' => $row['phone_verified_at'] !== null,
            'email'          => $row['email'],
            'city'           => $row['city'],
            'order_count'    => (int) $row['order_count'],
            'status'         => $row['status'],
            'last_login_at'  => $row['last_login_at'],
            'created_at'     => $row['created_at'],
        ];
    }
}
