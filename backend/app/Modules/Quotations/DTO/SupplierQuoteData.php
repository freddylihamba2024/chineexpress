<?php

namespace App\Modules\Quotations\DTO;

use App\Libraries\Cast;
use App\Modules\Quotations\Enums\SupplierQuoteStatus;
use App\OpenApi\Shape;

#[Shape('SupplierQuote', [
    'id' => 'int', 'inquiry_item_id' => 'int', 'product_name' => 'string', 'supplier_id' => 'int', 'supplier_name' => 'string', 'supplier_verification' => 'string',
    'quantity' => 'int', 'unit_price' => 'money', 'currency_code' => 'string', 'moq' => 'int?', 'production_days' => 'int?', 'valid_until' => 'datetime?',
    'supplier_reference' => 'string?', 'notes' => 'string?', 'status' => SupplierQuoteStatus::class, 'created_at' => 'datetime', 'files' => 'File[]',
])]
final class SupplierQuoteData
{
    /**
     * @param array<string, mixed>       $row
     * @param list<array<string, mixed>> $files
     *
     * @return array<string, mixed>
     */
    public static function from(array $row, array $files): array
    {
        return [
            'id'                    => (int) $row['id'],
            'inquiry_item_id'       => (int) $row['inquiry_item_id'],
            'product_name'          => $row['product_name_snapshot'],
            'supplier_id'           => (int) $row['supplier_id'],
            'supplier_name'         => $row['supplier_name'],
            'supplier_verification' => $row['verification_status'],
            'quantity'              => (int) $row['quoted_quantity'],
            'unit_price'            => $row['unit_price'],
            'currency_code'         => $row['currency_code'],
            'moq'                   => Cast::int($row['moq']),
            'production_days'       => Cast::int($row['production_days']),
            'valid_until'           => $row['valid_until'],
            'supplier_reference'    => $row['supplier_reference'],
            'notes'                 => $row['notes'],
            'status'                => $row['status'],
            'created_at'            => $row['created_at'],
            'files'                 => $files,
        ];
    }
}
