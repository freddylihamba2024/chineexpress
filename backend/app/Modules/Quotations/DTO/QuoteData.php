<?php

namespace App\Modules\Quotations\DTO;

use App\Libraries\Cast;
use App\Libraries\Dates;
use App\Modules\Quotations\Enums\QuoteStatus;
use App\OpenApi\Shape;

#[Shape('ServiceFeeRule', ['percent' => 'string', 'minimum' => 'string'])]
#[Shape('QuoteItem', ['id' => 'int', 'inquiry_item_id' => 'int?', 'description' => 'string', 'quantity' => 'int', 'unit_price' => 'money', 'line_total' => 'money'])]
#[Shape('QuoteRow', [
    'id' => 'int', 'quote_number' => 'string', 'status' => QuoteStatus::class, 'inquiry_id' => 'int', 'inquiry_number' => 'string', 'inquiry_title' => 'string?',
    'order_id' => 'int?', 'currency_code' => 'string', 'merchandise_subtotal' => 'money', 'service_fee' => 'money', 'other_fees' => 'money',
    'total_amount' => 'money', 'shipping_estimate' => 'money?', 'valid_until' => 'datetime?', 'sent_at' => 'datetime?', 'responded_at' => 'datetime?',
])]
#[Shape('Quote', [
    'exchange_rate' => 'string?', 'terms' => 'string?', 'payment_terms' => 'string?', 'estimated_delay_days' => 'int?', 'items' => 'QuoteItem[]',
], extends: 'QuoteRow')]
#[Shape('StaffQuoteRow', ['customer_id' => 'int', 'customer_name' => 'string', 'created_by' => 'string?', 'created_at' => 'datetime'], extends: 'QuoteRow')]
#[Shape('StaffQuoteItem', ['supplier_quote_id' => 'int?', 'supplier_name' => 'string?', 'supplier_unit_price' => 'money?', 'supplier_currency' => 'string?', 'shown_price' => 'money?', 'requested_quantity' => 'int?'], extends: 'QuoteItem')]
#[Shape('StaffQuote', [
    'exchange_rate' => 'string?', 'terms' => 'string?', 'payment_terms' => 'string?', 'estimated_delay_days' => 'int?', 'items' => 'StaffQuoteItem[]',
    'fee_reason' => 'string?', 'expected_service_fee' => 'money?', 'order_minimum' => 'money?',
], extends: 'StaffQuoteRow')]
final class QuoteData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function row(array $row): array
    {
        return [
            'id'                   => (int) $row['id'],
            'quote_number'         => $row['quote_number'],
            'status'               => self::isExpired($row) ? QuoteStatus::Expired->value : $row['status'],
            'inquiry_id'           => (int) $row['inquiry_id'],
            'inquiry_number'       => $row['inquiry_number'],
            'inquiry_title'        => $row['inquiry_title'],
            'order_id'             => Cast::int($row['order_id']),
            'currency_code'        => $row['currency_code'],
            'merchandise_subtotal' => $row['merchandise_subtotal'],
            'service_fee'          => $row['service_fee'],
            'other_fees'           => $row['other_fees'],
            'total_amount'         => $row['total_amount'],
            'shipping_estimate'    => $row['shipping_estimate'],
            'valid_until'          => $row['valid_until'],
            'sent_at'              => $row['sent_at'],
            'responded_at'         => $row['responded_at'],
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
            'created_by'    => Cast::name($row['author_first_name'], $row['author_last_name']),
            'created_at'    => $row['created_at'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed> Conditions communes au client et à l'équipe
     */
    public static function terms(array $row): array
    {
        return [
            'exchange_rate'        => $row['exchange_rate_snapshot'],
            'terms'                => $row['terms'],
            'payment_terms'        => $row['payment_terms'],
            'estimated_delay_days' => Cast::int($row['estimated_delay_days']),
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
            'id'              => (int) $row['id'],
            'inquiry_item_id' => Cast::int($row['inquiry_item_id']),
            'description'     => $row['description'],
            'quantity'        => (int) $row['quantity'],
            'unit_price'      => $row['unit_price'],
            'line_total'      => $row['line_total'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function staffItem(array $row): array
    {
        return self::item($row) + [
            'supplier_quote_id'   => Cast::int($row['supplier_quote_id']),
            'supplier_name'       => $row['supplier_name'],
            'supplier_unit_price' => $row['supplier_unit_price'],
            'supplier_currency'   => $row['supplier_currency'],
            'shown_price'         => $row['unit_price_snapshot'],
            'requested_quantity'  => Cast::int($row['requested_quantity']),
        ];
    }

    /** @param array<string, mixed> $row */
    public static function isExpired(array $row): bool
    {
        return $row['status'] === QuoteStatus::Sent->value && $row['valid_until'] !== null && $row['valid_until'] < Dates::now();
    }
}
