<?php

namespace App\Modules\Quotations\DTO;

use App\Libraries\Cast;
use App\Modules\Quotations\Enums\InquiryStatus;
use App\OpenApi\Shape;

#[Shape('InquiryItem', [
    'id' => 'int', 'product_id' => 'int?', 'product_slug' => 'string?', 'variant_id' => 'int?', 'image_url' => 'string?', 'product_name' => 'string',
    'reference_url' => 'string?', 'quantity' => 'int', 'specifications' => 'object?', 'note' => 'string?',
])]
#[Shape('StaffInquiryItem', ['shown_price' => 'money?', 'catalog_price' => 'money?'], extends: 'InquiryItem')]
#[Shape('InquiryRow', [
    'id' => 'int', 'inquiry_number' => 'string', 'status' => InquiryStatus::class, 'title' => 'string?', 'first_item' => 'string?', 'item_count' => 'int',
    'submitted_at' => 'datetime', 'closed_at' => 'datetime?',
])]
#[Shape('Inquiry', [
    'message' => 'string?', 'preferred_currency' => 'string', 'destination_address' => 'Address?', 'items' => 'InquiryItem[]', 'files' => 'File[]',
], extends: 'InquiryRow')]
#[Shape('StaffInquiryRow', [
    'customer_id' => 'int', 'customer_name' => 'string', 'assigned_to' => 'int?', 'assigned_name' => 'string?', 'partner_id' => 'int?', 'partner_name' => 'string?',
], extends: 'InquiryRow')]
#[Shape('StaffInquiry', [
    'message' => 'string?', 'preferred_currency' => 'string', 'destination_address' => 'Address?', 'items' => 'StaffInquiryItem[]', 'files' => 'File[]',
    'supplier_quotes' => 'SupplierQuote[]?',
], extends: 'StaffInquiryRow')]
#[Shape('PartnerInquiryRow', [
    'id' => 'int', 'inquiry_number' => 'string', 'status' => InquiryStatus::class, 'first_item' => 'string?', 'item_count' => 'int', 'submitted_at' => 'datetime',
])]
#[Shape('PartnerInquiry', ['items' => 'InquiryItem[]', 'files' => 'File[]', 'supplier_quotes' => 'SupplierQuote[]'], extends: 'PartnerInquiryRow')]
final class InquiryData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function row(array $row): array
    {
        return self::partnerRow($row) + ['title' => $row['title'], 'closed_at' => $row['closed_at']];
    }

    /**
     * Ni titre, ni message, ni identité : le client peut s'y nommer.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function partnerRow(array $row): array
    {
        return [
            'id'             => (int) $row['id'],
            'inquiry_number' => $row['inquiry_number'],
            'status'         => $row['status'],
            'first_item'     => $row['first_item'],
            'item_count'     => (int) $row['item_count'],
            'submitted_at'   => $row['submitted_at'],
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
            'customer_id'   => (int) $row['customer_id'],
            'customer_name' => Cast::name($row['first_name'], $row['last_name']),
            'assigned_to'   => Cast::int($row['assigned_to']),
            'assigned_name' => Cast::name($row['agent_first_name'], $row['agent_last_name']),
            'partner_id'    => Cast::int($row['sourcing_assigned_to']),
            'partner_name'  => Cast::name($row['partner_first_name'], $row['partner_last_name']),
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
            'id'             => (int) $row['id'],
            'product_id'     => Cast::int($row['product_id']),
            'product_slug'   => $row['slug'],
            'variant_id'     => Cast::int($row['variant_id']),
            'image_url'      => $row['image_url'],
            'product_name'   => $row['product_name_snapshot'],
            'reference_url'  => $row['reference_url'],
            'quantity'       => (int) $row['requested_quantity'],
            'specifications' => Cast::json($row['requested_specifications']),
            'note'           => $row['customer_note'],
        ];
    }

    /**
     * Avec les prix de vente, que le partenaire en Chine ne doit pas voir.
     *
     * @param array<string, mixed> $row
     * @param string|null          $catalogPrice Prix du catalogue aujourd'hui, pour la même quantité
     *
     * @return array<string, mixed>
     */
    public static function staffItem(array $row, ?string $catalogPrice): array
    {
        return self::item($row) + ['shown_price' => $row['unit_price_snapshot'], 'catalog_price' => $catalogPrice];
    }
}
