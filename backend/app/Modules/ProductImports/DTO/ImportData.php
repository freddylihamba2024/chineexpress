<?php

namespace App\Modules\ProductImports\DTO;

use App\Libraries\Cast;
use App\Modules\ProductImports\Enums\ImportStatus;
use App\OpenApi\Shape;

#[Shape('ImportPriceTier', ['min_quantity' => 'int', 'price' => 'string', 'currency' => 'string?', 'cost_usd' => 'money?', 'unit_price' => 'money?'])]
#[Shape('CategoryMargin', ['category_id' => 'int', 'margin_percent' => 'string'])]
#[Shape('ImportPricing', ['margin_percent' => 'string', 'categories' => 'CategoryMargin[]', 'rounding' => 'string', 'auto_rate' => 'bool', 'cny_rate' => 'string?', 'cny_rate_at' => 'datetime?', 'cny_source' => 'string?', 'tiers' => 'ImportPriceTier[]'])]
#[Shape('ProductImport', [
    'id' => 'int', 'source_url' => 'string', 'platform' => 'string?', 'status' => ImportStatus::class, 'extracted' => 'object?', 'error_message' => 'string?',
    'product_id' => 'int?', 'product_name' => 'string?', 'requested_by' => 'string?', 'created_at' => 'datetime', 'completed_at' => 'datetime?',
])]
final class ImportData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function from(array $row): array
    {
        return [
            'id'            => (int) $row['id'],
            'source_url'    => $row['source_url'],
            'platform'      => $row['platform'],
            'status'        => $row['status'],
            'extracted'     => Cast::json($row['raw_payload']),
            'error_message' => $row['error_message'],
            'product_id'    => Cast::int($row['imported_product_id']),
            'product_name'  => $row['product_name'],
            'requested_by'  => Cast::name($row['first_name'], $row['last_name']),
            'created_at'    => $row['created_at'],
            'completed_at'  => $row['completed_at'],
        ];
    }
}
