<?php

namespace App\Modules\Support\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

class ConversationModel extends BaseModel
{
    protected $table = 'conversations';

    /**
     * @param array{status: ?string, search: ?string, assigned_to: ?int} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageForStaff(array $filters, int $page, int $perPage): array
    {
        $builder = $this->listing('customer');

        if ($filters['status'] !== null) {
            $builder->where('c.status', $filters['status']);
        }

        if ($filters['assigned_to'] !== null) {
            $builder->where('c.assigned_to', $filters['assigned_to']);
        }

        if ($filters['search'] !== null) {
            $builder->groupStart()->like('c.subject', $filters['search'])->orLike('u.first_name', $filters['search'])
                ->orLike('u.last_name', $filters['search'])->orLike('o.order_number', $filters['search'])->groupEnd();
        }

        return $this->pageOf($builder->orderBy('c.updated_at', 'DESC')->orderBy('c.id', 'DESC'), $page, $perPage);
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageForCustomer(int $customerId, int $page, int $perPage): array
    {
        return $this->pageOf(
            $this->listing('staff')->where('c.customer_id', $customerId)->orderBy('c.updated_at', 'DESC')->orderBy('c.id', 'DESC'),
            $page,
            $perPage,
        );
    }

    /**
     * @param string $unreadFrom Auteur des messages à compter comme non lus : customer ou staff
     *
     * @return array<string, mixed>|null
     */
    public function findConversation(int $id, string $unreadFrom): ?array
    {
        return $this->listing($unreadFrom)->where('c.id', $id)->get()->getRowArray();
    }

    public function open(int $customerId, ?int $orderId, string $subject): int
    {
        return $this->insertRow(['customer_id' => $customerId, 'order_id' => $orderId, 'subject' => $subject]);
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }

    /** @return list<array<string, mixed>> Du plus ancien au plus récent */
    public function messages(int $id, ?int $beforeId, int $limit): array
    {
        return array_reverse($this->db->query(
            'SELECT m.id, m.sender_type, m.message, m.attachment_url, m.read_at, m.created_at, u.first_name
               FROM conversation_messages m LEFT JOIN users u ON u.id = m.sender_id
              WHERE m.conversation_id = ? AND (? IS NULL OR m.id < ?) ORDER BY m.id DESC LIMIT ?',
            [$id, $beforeId, $beforeId, $limit],
        )->getResultArray());
    }

    public function addMessage(int $id, ?int $senderId, string $senderType, string $message, ?string $attachmentUrl): void
    {
        $this->db->table('conversation_messages')->insert([
            'conversation_id' => $id,
            'sender_id'       => $senderId,
            'sender_type'     => $senderType,
            'message'         => $message,
            'attachment_url'  => $attachmentUrl,
        ]);
    }

    /** @param string $from Auteur des messages lus : customer ou staff */
    public function markRead(int $id, string $from): void
    {
        $this->db->query(
            'UPDATE conversation_messages SET read_at = UTC_TIMESTAMP() WHERE conversation_id = ? AND sender_type = ? AND read_at IS NULL',
            [$id, $from],
        );
    }

    private function listing(string $unreadFrom): BaseBuilder
    {
        return $this->db->table('conversations c')
            ->select('c.*, o.order_number, u.first_name, u.last_name, a.first_name AS agent_first_name, a.last_name AS agent_last_name')
            ->select('(SELECT m.message FROM conversation_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message', false)
            ->select('(SELECT m.sender_type FROM conversation_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_sender', false)
            ->select('(SELECT COUNT(*) FROM conversation_messages m WHERE m.conversation_id = c.id AND m.read_at IS NULL AND m.sender_type = '
                . $this->db->escape($unreadFrom) . ') AS unread', false)
            ->join('users u', 'u.id = c.customer_id')
            ->join('users a', 'a.id = c.assigned_to', 'left')
            ->join('orders o', 'o.id = c.order_id', 'left');
    }
}
