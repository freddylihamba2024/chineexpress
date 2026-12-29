<?php

namespace App\Modules\Support\DTO;

use App\Libraries\Cast;
use App\Modules\Support\Enums\ConversationStatus;
use App\OpenApi\Shape;

#[Shape('Conversation', [
    'id' => 'int', 'subject' => 'string?', 'status' => ConversationStatus::class, 'order_id' => 'int?', 'order_number' => 'string?',
    'last_message' => 'string?', 'last_sender' => 'string?', 'unread' => 'int', 'created_at' => 'datetime', 'updated_at' => 'datetime',
])]
#[Shape('StaffConversation', ['customer_id' => 'int', 'customer_name' => 'string', 'assigned_to' => 'int?', 'assigned_name' => 'string?'], extends: 'Conversation')]
#[Shape('Message', [
    'id' => 'int', 'sender_type' => 'string', 'sender_name' => 'string?', 'message' => 'string', 'attachment_url' => 'string?', 'read_at' => 'datetime?', 'created_at' => 'datetime',
])]
#[Shape('MessageThread', ['conversation' => 'Conversation', 'messages' => 'Message[]'])]
#[Shape('StaffMessageThread', ['conversation' => 'StaffConversation', 'messages' => 'Message[]'])]
final class ConversationData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function forCustomer(array $row): array
    {
        return [
            'id'           => (int) $row['id'],
            'subject'      => $row['subject'],
            'status'       => $row['status'],
            'order_id'     => Cast::int($row['order_id']),
            'order_number' => $row['order_number'],
            'last_message' => $row['last_message'] === null ? null : mb_strimwidth($row['last_message'], 0, 140, '…'),
            'last_sender'  => $row['last_sender'],
            'unread'       => (int) $row['unread'],
            'created_at'   => $row['created_at'],
            'updated_at'   => $row['updated_at'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function forStaff(array $row): array
    {
        return self::forCustomer($row) + [
            'customer_id'   => (int) $row['customer_id'],
            'customer_name' => Cast::name($row['first_name'], $row['last_name']),
            'assigned_to'   => Cast::int($row['assigned_to']),
            'assigned_name' => Cast::name($row['agent_first_name'], $row['agent_last_name']),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function message(array $row): array
    {
        return [
            'id'             => (int) $row['id'],
            'sender_type'    => $row['sender_type'],
            'sender_name'    => $row['sender_type'] === 'system' ? null : $row['first_name'],
            'message'        => $row['message'],
            'attachment_url' => $row['attachment_url'],
            'read_at'        => $row['read_at'],
            'created_at'     => $row['created_at'],
        ];
    }
}
