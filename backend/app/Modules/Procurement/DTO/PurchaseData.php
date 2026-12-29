<?php

namespace App\Modules\Procurement\DTO;

use App\Libraries\Cast;
use App\Modules\Procurement\Enums\DisbursementStatus;
use App\Modules\Procurement\Enums\ProcurementStep;
use App\Modules\Procurement\Enums\PurchaseStatus;
use App\OpenApi\Shape;

#[Shape('PurchaseItem', [
    'id' => 'int', 'order_item_id' => 'int?', 'image_url' => 'string?', 'description' => 'string', 'specifications' => 'object?', 'quantity' => 'int',
    'unit_cost' => 'money', 'line_total' => 'money',
])]
#[Shape('PartnerPurchaseRow', [
    'id' => 'int', 'purchase_order_number' => 'string', 'inquiry_number' => 'string?', 'supplier_name' => 'string', 'first_item' => 'string?', 'step' => ProcurementStep::class,
    'currency_code' => 'string', 'total_amount' => 'money', 'supplier_order_reference' => 'string?', 'expected_ready_at' => 'datetime?', 'created_at' => 'datetime',
])]
#[Shape('PurchaseStep', ['status' => 'string', 'note' => 'string?', 'changed_at' => 'datetime'])]
#[Shape('StaffPurchaseStep', ['old_status' => 'string?', 'changed_by' => 'string?'], extends: 'PurchaseStep')]
#[Shape('PartnerPurchase', [
    'merchandise_total' => 'money', 'supplier_shipping_cost' => 'money', 'items' => 'PurchaseItem[]', 'history' => 'PurchaseStep[]', 'files' => 'File[]',
], extends: 'PartnerPurchaseRow')]
#[Shape('PurchaseRow', [
    'order_id' => 'int', 'order_number' => 'string', 'supplier_id' => 'int', 'status' => PurchaseStatus::class, 'disbursed_amount' => 'money', 'partner_id' => 'int?', 'partner_name' => 'string?',
], extends: 'PartnerPurchaseRow')]
#[Shape('Disbursement', [
    'id' => 'int', 'amount' => 'money', 'currency_code' => 'string', 'payment_method' => 'string?', 'recipient_reference' => 'string?', 'transaction_reference' => 'string?',
    'status' => DisbursementStatus::class, 'paid_at' => 'datetime?', 'recorded_by' => 'string?', 'created_at' => 'datetime', 'files' => 'File[]',
])]
#[Shape('Purchase', [
    'merchandise_total' => 'money', 'supplier_shipping_cost' => 'money', 'ordered_at' => 'datetime?', 'received_at' => 'datetime?', 'items' => 'PurchaseItem[]',
    'history' => 'StaffPurchaseStep[]', 'files' => 'File[]', 'disbursements' => 'Disbursement[]',
], extends: 'PurchaseRow')]
final class PurchaseData
{
    /**
     * Sans numéro de commande, client, prix de vente ni décaissement.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function partnerRow(array $row): array
    {
        return [
            'id'                       => (int) $row['id'],
            'purchase_order_number'    => $row['purchase_order_number'],
            'inquiry_number'           => $row['inquiry_number'],
            'supplier_name'            => $row['supplier_name'],
            'first_item'               => $row['first_item'],
            'step'                     => $row['procurement_status'],
            'currency_code'            => $row['currency_code'],
            'total_amount'             => $row['total_amount'],
            'supplier_order_reference' => $row['supplier_order_reference'],
            'expected_ready_at'        => $row['expected_ready_at'],
            'created_at'               => $row['created_at'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function row(array $row): array
    {
        return self::partnerRow($row) + [
            'order_id'         => (int) $row['order_id'],
            'order_number'     => $row['order_number'],
            'supplier_id'      => (int) $row['supplier_id'],
            'status'           => $row['status'],
            'disbursed_amount' => $row['disbursed'],
            'partner_id'       => Cast::int($row['assigned_to']),
            'partner_name'     => Cast::name($row['partner_first_name'], $row['partner_last_name']),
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
            'order_item_id'  => Cast::int($row['order_item_id']),
            'image_url'      => $row['image_url'],
            'description'    => $row['description'],
            'specifications' => Cast::json($row['specifications_snapshot']),
            'quantity'       => (int) $row['quantity'],
            'unit_cost'      => $row['unit_cost'],
            'line_total'     => $row['line_total'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function step(array $row): array
    {
        return ['status' => $row['new_status'], 'note' => $row['note'], 'changed_at' => $row['changed_at']];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function staffStep(array $row): array
    {
        return self::step($row) + ['old_status' => $row['old_status'], 'changed_by' => Cast::name($row['first_name'], $row['last_name'])];
    }

    /**
     * @param array<string, mixed>       $row
     * @param list<array<string, mixed>> $files
     *
     * @return array<string, mixed>
     */
    public static function disbursement(array $row, array $files): array
    {
        return [
            'id'                    => (int) $row['id'],
            'amount'                => $row['amount'],
            'currency_code'         => $row['currency_code'],
            'payment_method'        => $row['payment_method'],
            'recipient_reference'   => $row['recipient_reference'],
            'transaction_reference' => $row['transaction_reference'],
            'status'                => $row['status'],
            'paid_at'               => $row['paid_at'],
            'recorded_by'           => Cast::name($row['first_name'], $row['last_name']),
            'created_at'            => $row['created_at'],
            'files'                 => $files,
        ];
    }
}
