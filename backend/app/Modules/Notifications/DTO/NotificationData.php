<?php

namespace App\Modules\Notifications\DTO;

use App\Libraries\Cast;
use App\OpenApi\Shape;

#[Shape('Notification', ['id' => 'int', 'title' => 'string', 'body' => 'string', 'target' => 'NotificationTarget?', 'read_at' => 'datetime?', 'created_at' => 'datetime'])]
#[Shape('NotificationTarget', ['type' => 'string', 'id' => 'int'])]
final class NotificationData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function from(array $row): array
    {
        return [
            'id'         => (int) $row['id'],
            'title'      => $row['title'],
            'body'       => $row['body'],
            'target'     => Cast::json($row['data']),
            'read_at'    => $row['read_at'],
            'created_at' => $row['created_at'],
        ];
    }
}
