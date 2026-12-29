<?php

namespace App\Modules\Categories\DTO;

use App\Libraries\Cast;
use App\OpenApi\Shape;

#[Shape('Category', ['id' => 'int', 'parent_id' => 'int?', 'name' => 'string', 'slug' => 'string', 'description' => 'string?', 'image_url' => 'string?', 'product_count' => 'int'])]
#[Shape('AdminCategory', ['sort_order' => 'int', 'status' => 'string'], extends: 'Category')]
final class CategoryData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function public(array $row): array
    {
        return [
            'id'            => (int) $row['id'],
            'parent_id'     => Cast::int($row['parent_id']),
            'name'          => $row['name'],
            'slug'          => $row['slug'],
            'description'   => $row['description'],
            'image_url'     => $row['image_path'],
            'product_count' => (int) $row['product_count'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function admin(array $row): array
    {
        return self::public($row) + ['sort_order' => (int) $row['sort_order'], 'status' => $row['status']];
    }
}
