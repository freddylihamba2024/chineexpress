<?php

namespace App\Modules\Orders\DTO;

use App\Libraries\Cast;
use App\Libraries\Money;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Orders\Services\DepositService;
use App\OpenApi\Shape;

#[Shape('OrderItem', [
    'id' => 'int', 'product_id' => 'int?', 'variant_id' => 'int?', 'image_url' => 'string?', 'product_name' => 'string', 'sku' => 'string?',
    'specifications' => 'object?', 'quantity' => 'int', 'unit_price' => 'money', 'line_total' => 'money',
])]
#[Shape('OrderStep', ['status' => OrderStatus::class, 'note' => 'string?', 'changed_at' => 'datetime'])]
#[Shape('StaffOrderStep', ['old_status' => 'string?', 'changed_by' => 'string?'], extends: 'OrderStep')]
#[Shape('OrderDeposit', ['percent' => 'int', 'amount' => 'money', 'message' => 'string?'])]
#[Shape('OrderRow', [
    'id' => 'int', 'order_number' => 'string', 'status' => OrderStatus::class, 'payment_status' => PaymentStatus::class, 'first_item' => 'string?', 'item_count' => 'int',
    'currency_code' => 'string', 'merchandise_subtotal' => 'money', 'service_fee' => 'money', 'other_fees' => 'money', 'total_amount' => 'money',
    'amount_paid' => 'money', 'amount_due' => 'money', 'shipping_amount' => 'money?', 'shipping_paid' => 'money', 'shipping_due' => 'money', 'deposit' => 'OrderDeposit?',
    'created_at' => 'datetime', 'confirmed_at' => 'datetime?', 'completed_at' => 'datetime?',
])]
#[Shape('Order', [
    'quote_id' => 'int?', 'quote_number' => 'string?', 'customer_note' => 'string?', 'delivery_address' => 'Address?', 'items' => 'OrderItem[]', 'history' => 'OrderStep[]',
], extends: 'OrderRow')]
#[Shape('StaffOrderRow', ['customer_id' => 'int', 'customer_name' => 'string', 'customer_phone' => 'string', 'purchase_allowed' => 'bool'], extends: 'OrderRow')]
#[Shape('StaffOrder', [
    'quote_id' => 'int?', 'quote_number' => 'string?', 'inquiry_id' => 'int?', 'inquiry_number' => 'string?', 'customer_note' => 'string?', 'internal_note' => 'string?',
    'delivery_address' => 'Address?', 'items' => 'OrderItem[]', 'history' => 'StaffOrderStep[]',
], extends: 'StaffOrderRow')]
final class OrderData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function row(array $row, DepositService $deposits): array
    {
        return [
            'id'                   => (int) $row['id'],
            'order_number'         => $row['order_number'],
            'status'               => $row['order_status'],
            'payment_status'       => $row['payment_status'],
            'first_item'           => $row['first_item'],
            'item_count'           => (int) $row['item_count'],
            'currency_code'        => $row['currency_code'],
            'merchandise_subtotal' => $row['merchandise_subtotal'],
            'service_fee'          => $row['service_fee'],
            'other_fees'           => $row['other_fees'],
            'total_amount'         => $row['total_amount'],
            'amount_paid'          => $row['amount_paid'],
            'amount_due'           => self::due($row['total_amount'], $row['amount_paid']),
            'shipping_amount'      => $row['shipping_amount'],
            'shipping_paid'        => Money::of($row['shipping_paid']),
            'shipping_due'         => self::due($row['shipping_amount'], $row['shipping_paid']),
            'deposit'              => $deposits->offer($row),
            'created_at'           => $row['created_at'],
            'confirmed_at'         => $row['confirmed_at'],
            'completed_at'         => $row['completed_at'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function staffRow(array $row, DepositService $deposits): array
    {
        return self::row($row, $deposits) + [
            'customer_id'      => (int) $row['customer_id'],
            'customer_name'    => Cast::name($row['first_name'], $row['last_name']),
            'customer_phone'   => $row['customer_phone'],
            'purchase_allowed' => DepositService::allowsPurchase($row),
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
            'variant_id'     => Cast::int($row['variant_id']),
            'image_url'      => $row['image_url'],
            'product_name'   => $row['product_name_snapshot'],
            'sku'            => $row['sku_snapshot'],
            'specifications' => Cast::json($row['specifications_snapshot']),
            'quantity'       => (int) $row['quantity'],
            'unit_price'     => $row['unit_price'],
            'line_total'     => $row['line_total'],
        ];
    }

    /**
     * Le client ne voit ni l'auteur ni la note interne d'un changement.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function step(array $row): array
    {
        return ['status' => $row['new_status'], 'note' => null, 'changed_at' => $row['changed_at']];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function staffStep(array $row): array
    {
        return ['note' => $row['note'], 'old_status' => $row['old_status'], 'changed_by' => Cast::name($row['first_name'], $row['last_name'])] + self::step($row);
    }

    private static function due(?string $amount, ?string $paid): string
    {
        $due = Money::sub($amount, $paid);

        return Money::isPositive($due) ? $due : '0.00';
    }
}
