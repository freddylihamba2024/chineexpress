<?php

namespace App\Modules\Suppliers\DTO;

use App\Libraries\Cast;
use App\OpenApi\Shape;

#[Shape('SupplierOption', ['id' => 'int', 'name' => 'string', 'city' => 'string?', 'supplier_type' => 'string', 'verification_status' => 'string'])]
#[Shape('SupplierRow', ['platform' => 'string?', 'status' => 'string', 'profile_url' => 'string?', 'created_at' => 'datetime'], extends: 'SupplierOption')]
#[Shape('SupplierContact', ['contact_name' => 'string?', 'email' => 'string?', 'phone' => 'string?', 'messaging_app' => 'string?', 'messaging_handle' => 'string?', 'is_primary' => 'bool'])]
#[Shape('SupplierTerms', [
    'supplier_product_url' => 'string?', 'supplier_sku' => 'string?', 'current_unit_price' => 'money?', 'currency_code' => 'string?', 'moq' => 'int',
    'lead_time_days' => 'int?', 'is_preferred' => 'bool', 'status' => 'string',
])]
#[Shape('SupplierProduct', ['id' => 'int', 'product_id' => 'int', 'product_name' => 'string'], extends: 'SupplierTerms')]
#[Shape('ProductSupplier', ['id' => 'int', 'supplier_id' => 'int', 'supplier_name' => 'string'], extends: 'SupplierTerms')]
#[Shape('Supplier', [
    'country_id' => 'int', 'country' => 'string', 'website_url' => 'string?', 'external_supplier_id' => 'string?', 'notes' => 'string?',
    'contacts' => 'SupplierContact[]', 'products' => 'SupplierProduct[]',
], extends: 'SupplierRow')]
final class SupplierData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function option(array $row): array
    {
        return [
            'id'                  => (int) $row['id'],
            'name'                => $row['name'],
            'city'                => $row['city'],
            'supplier_type'       => $row['supplier_type'],
            'verification_status' => $row['verification_status'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function row(array $row): array
    {
        return self::option($row) + [
            'platform'    => $row['platform'],
            'status'      => $row['status'],
            'profile_url' => $row['profile_url'],
            'created_at'  => $row['created_at'],
        ];
    }

    /**
     * @param array<string, mixed>       $row
     * @param list<array<string, mixed>> $contacts
     * @param list<array<string, mixed>> $products
     *
     * @return array<string, mixed>
     */
    public static function details(array $row, array $contacts, array $products): array
    {
        return self::row($row) + [
            'country_id'           => (int) $row['country_id'],
            'country'              => $row['country'],
            'website_url'          => $row['website_url'],
            'external_supplier_id' => $row['external_supplier_id'],
            'notes'                => $row['notes'],
            'contacts'             => array_map(static fn (array $contact): array => [
                'contact_name'     => $contact['contact_name'],
                'email'            => $contact['email'],
                'phone'            => $contact['phone'],
                'messaging_app'    => $contact['messaging_app'],
                'messaging_handle' => $contact['messaging_handle'],
                'is_primary'       => (bool) $contact['is_primary'],
            ], $contacts),
            'products' => array_map(static fn (array $product): array => [
                'id'           => (int) $product['id'],
                'product_id'   => (int) $product['product_id'],
                'product_name' => $product['product_name'],
            ] + self::terms($product), $products),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function ofProduct(array $row): array
    {
        return ['id' => (int) $row['id'], 'supplier_id' => (int) $row['supplier_id'], 'supplier_name' => $row['supplier_name']] + self::terms($row);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function terms(array $row): array
    {
        return [
            'supplier_product_url' => $row['supplier_product_url'],
            'supplier_sku'         => $row['supplier_sku'],
            'current_unit_price'   => $row['current_unit_price'],
            'currency_code'        => $row['currency_code'],
            'moq'                  => (int) $row['moq'],
            'lead_time_days'       => Cast::int($row['lead_time_days']),
            'is_preferred'         => (bool) $row['is_preferred'],
            'status'               => $row['status'],
        ];
    }
}
