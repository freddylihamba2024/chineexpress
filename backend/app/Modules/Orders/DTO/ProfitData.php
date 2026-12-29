<?php

namespace App\Modules\Orders\DTO;

use App\Libraries\Cast;
use App\Modules\Orders\Enums\CostCategory;
use App\Modules\Orders\Enums\OrderStatus;
use App\OpenApi\Shape;

#[Shape('OrderCost', ['id' => 'int', 'category' => CostCategory::class, 'amount' => 'money', 'note' => 'string?', 'created_by' => 'string?', 'created_at' => 'datetime'])]
#[Shape('OrderProfit', [
    'received' => 'money', 'supplier_cost' => 'money?', 'shipping_cost' => 'money?', 'other_costs' => 'money', 'total_costs' => 'money?', 'profit' => 'money?',
    'is_final' => 'bool', 'missing' => 'string[]', 'costs' => 'OrderCost[]',
])]
#[Shape('ProfitRow', [
    'order_id' => 'int', 'order_number' => 'string', 'customer_name' => 'string', 'status' => OrderStatus::class, 'closed_at' => 'datetime',
    'received' => 'money', 'total_costs' => 'money?', 'profit' => 'money?', 'is_final' => 'bool',
])]
#[Shape('ProfitReport', [
    'from' => 'string', 'to' => 'string', 'orders' => 'int', 'incomplete' => 'int', 'received' => 'money', 'total_costs' => 'money', 'profit' => 'money', 'average' => 'money?', 'rows' => 'ProfitRow[]',
])]
final class ProfitData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function cost(array $row): array
    {
        return [
            'id'         => (int) $row['id'],
            'category'   => $row['category'],
            'amount'     => $row['amount'],
            'note'       => $row['note'],
            'created_by' => Cast::name($row['first_name'], $row['last_name']),
            'created_at' => $row['created_at'],
        ];
    }

    /**
     * @param array<string, mixed> $order
     * @param array<string, mixed> $profit
     *
     * @return array<string, mixed>
     */
    public static function row(array $order, array $profit): array
    {
        return [
            'order_id'      => (int) $order['id'],
            'order_number'  => $order['order_number'],
            'customer_name' => Cast::name($order['first_name'], $order['last_name']),
            'status'        => $order['order_status'],
            'closed_at'     => $order['closed_at'],
        ] + array_intersect_key($profit, array_flip(['received', 'total_costs', 'profit', 'is_final']));
    }
}
