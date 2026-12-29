<?php

namespace App\Modules\Payments\DTO;

use App\Libraries\Cast;
use App\Modules\Payments\Enums\PaymentPurpose;
use App\Modules\Payments\Enums\PaymentState;
use App\Modules\Payments\Enums\RefundStatus;
use App\OpenApi\Shape;

#[Shape('PaymentRow', [
    'id' => 'int', 'payment_number' => 'string', 'order_id' => 'int', 'order_number' => 'string', 'purpose' => PaymentPurpose::class, 'status' => PaymentState::class,
    'method' => 'string', 'amount' => 'money', 'currency_code' => 'string', 'exchange_rate' => 'string?', 'order_currency_amount' => 'money?',
    'refunded_amount' => 'money', 'transaction_reference' => 'string?', 'paid_at' => 'datetime?', 'verified_at' => 'datetime?', 'rejection_reason' => 'string?', 'created_at' => 'datetime',
])]
#[Shape('Payment', ['files' => 'File[]'], extends: 'PaymentRow')]
#[Shape('StaffPaymentRow', ['customer_id' => 'int', 'customer_name' => 'string', 'verified_by' => 'string?', 'recorded_by' => 'string?', 'recorded_by_id' => 'int?'], extends: 'PaymentRow')]
#[Shape('StaffPayment', ['files' => 'File[]', 'refunds' => 'Refund[]'], extends: 'StaffPaymentRow')]
#[Shape('Refund', [
    'id' => 'int', 'payment_id' => 'int', 'payment_number' => 'string', 'order_id' => 'int', 'order_number' => 'string', 'amount' => 'money', 'currency_code' => 'string',
    'reason' => 'string', 'status' => RefundStatus::class, 'external_reference' => 'string?', 'requested_by' => 'string', 'requested_by_id' => 'int', 'processed_by' => 'string?',
    'processed_at' => 'datetime?', 'created_at' => 'datetime',
])]
final class PaymentData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function row(array $row): array
    {
        return [
            'id'                    => (int) $row['id'],
            'payment_number'        => $row['payment_number'],
            'order_id'              => (int) $row['order_id'],
            'order_number'          => $row['order_number'],
            'purpose'               => $row['purpose'],
            'status'                => $row['status'],
            'method'                => $row['method_name'],
            'amount'                => $row['amount'],
            'currency_code'         => $row['currency_code'],
            'exchange_rate'         => $row['exchange_rate_snapshot'],
            'order_currency_amount' => $row['order_currency_amount'],
            'refunded_amount'       => $row['refunded_amount'],
            'transaction_reference' => $row['transaction_reference'],
            'paid_at'               => $row['paid_at'],
            'verified_at'           => $row['verified_at'],
            'rejection_reason'      => $row['rejection_reason'],
            'created_at'            => $row['created_at'],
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
            'customer_id'    => (int) $row['customer_id'],
            'customer_name'  => Cast::name($row['first_name'], $row['last_name']),
            'verified_by'    => Cast::name($row['verifier_first_name'], $row['verifier_last_name']),
            'recorded_by'    => Cast::name($row['recorder_first_name'], $row['recorder_last_name']),
            'recorded_by_id' => Cast::int($row['recorded_by']),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function refund(array $row): array
    {
        return [
            'id'                 => (int) $row['id'],
            'payment_id'         => (int) $row['payment_id'],
            'payment_number'     => $row['payment_number'],
            'order_id'           => (int) $row['order_id'],
            'order_number'       => $row['order_number'],
            'amount'             => $row['amount'],
            'currency_code'      => $row['currency_code'],
            'reason'             => $row['reason'],
            'status'             => $row['status'],
            'external_reference' => $row['external_reference'],
            'requested_by'       => Cast::name($row['requester_first_name'], $row['requester_last_name']),
            'requested_by_id'    => (int) $row['requested_by'],
            'processed_by'       => Cast::name($row['processor_first_name'], $row['processor_last_name']),
            'processed_at'       => $row['processed_at'],
            'created_at'         => $row['created_at'],
        ];
    }
}
