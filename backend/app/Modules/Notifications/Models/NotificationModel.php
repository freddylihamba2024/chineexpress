<?php

namespace App\Modules\Notifications\Models;

use App\Models\BaseModel;

class NotificationModel extends BaseModel
{
    private const SEND_LOCK = 'chine_express_notifications';

    protected $table = 'notifications';

    /** @param array<string, mixed>|null $data */
    public function addInApp(int $userId, string $title, string $body, ?array $data): void
    {
        $this->insertRow([
            'user_id' => $userId,
            'channel' => 'in_app',
            'title'   => $title,
            'body'    => $body,
            'data'    => self::json($data),
            'status'  => 'sent',
            'sent_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /** Sans effet si le compte est inactif ou sans e-mail. */
    public function queueEmail(int $userId, string $title, string $body, ?array $data): void
    {
        $this->db->query(
            "INSERT INTO notifications (user_id, channel, title, body, data)
             SELECT id, 'email', ?, ?, ? FROM users WHERE id = ? AND email IS NOT NULL AND status = 'active' AND deleted_at IS NULL",
            [$title, $body, self::json($data), $userId],
        );
    }

    /** Sans effet si le numéro n'est pas vérifié. */
    public function queueWhatsApp(int $userId, string $title, string $body, ?array $data): void
    {
        $this->db->query(
            "INSERT INTO notifications (user_id, channel, title, body, data)
             SELECT id, 'whatsapp', ?, ?, ? FROM users WHERE id = ? AND phone_verified_at IS NOT NULL AND status = 'active' AND deleted_at IS NULL",
            [$title, $body, self::json($data), $userId],
        );
    }

    /** Prévient dans l'application toute l'équipe qui a cette permission. */
    public function addInAppForPermission(string $permission, string $title, string $body, ?array $data): void
    {
        $this->db->query(
            "INSERT INTO notifications (user_id, channel, title, body, data, status, sent_at)
             SELECT DISTINCT u.id, 'in_app', ?, ?, ?, 'sent', UTC_TIMESTAMP()
               FROM users u
               JOIN user_roles ur ON ur.user_id = u.id
               JOIN role_permissions rp ON rp.role_id = ur.role_id
               JOIN permissions p ON p.id = rp.permission_id
              WHERE p.code = ? AND u.status = 'active' AND u.deleted_at IS NULL",
            [$title, $body, self::json($data), $permission],
        );
    }

    /** Même équipe que addInAppForPermission(), limitée aux comptes qui ont un e-mail. */
    public function queueEmailForPermission(string $permission, string $title, string $body, ?array $data): void
    {
        $this->db->query(
            "INSERT INTO notifications (user_id, channel, title, body, data)
             SELECT DISTINCT u.id, 'email', ?, ?, ?
               FROM users u
               JOIN user_roles ur ON ur.user_id = u.id
               JOIN role_permissions rp ON rp.role_id = ur.role_id
               JOIN permissions p ON p.id = rp.permission_id
              WHERE p.code = ? AND u.email IS NOT NULL AND u.status = 'active' AND u.deleted_at IS NULL",
            [$title, $body, self::json($data), $permission],
        );
    }

    public function addInAppForAllCustomers(string $title, string $body): int
    {
        $this->db->query(
            "INSERT INTO notifications (user_id, channel, title, body, status, sent_at)
             SELECT id, 'in_app', ?, ?, 'sent', UTC_TIMESTAMP() FROM users
              WHERE account_type IN ('individual', 'business') AND status = 'active' AND deleted_at IS NULL",
            [$title, $body],
        );

        return $this->db->affectedRows();
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function inbox(int $userId, bool $unreadOnly, int $page, int $perPage): array
    {
        $builder = $this->db->table('notifications')
            ->select('id, title, body, data, read_at, created_at')
            ->where('user_id', $userId)->where('channel', 'in_app');

        if ($unreadOnly) {
            $builder->where('read_at', null);
        }

        return $this->pageOf($builder->orderBy('id', 'DESC'), $page, $perPage);
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) AS n FROM notifications WHERE user_id = ? AND channel = 'in_app' AND read_at IS NULL",
            [$userId],
        )->getRowArray()['n'];
    }

    /** @param int|null $id Null : toutes les notifications */
    public function markRead(int $userId, ?int $id): void
    {
        $this->db->query(
            "UPDATE notifications SET read_at = UTC_TIMESTAMP(), status = 'read'
              WHERE user_id = ? AND channel = 'in_app' AND read_at IS NULL AND (? IS NULL OR id = ?)",
            [$userId, $id, $id],
        );
    }

    /** Empêche deux tâches planifiées d'envoyer les mêmes messages. */
    public function acquireSendLock(): bool
    {
        return (int) $this->db->query('SELECT GET_LOCK(?, 0) AS l', [self::SEND_LOCK])->getRowArray()['l'] === 1;
    }

    public function releaseSendLock(): void
    {
        $this->db->query('DO RELEASE_LOCK(?)', [self::SEND_LOCK]);
    }

    /** @return list<array<string, mixed>> */
    public function queued(int $limit): array
    {
        return $this->db->query(
            "SELECT n.id, n.channel, n.title, n.body, n.data, n.attempts, u.first_name, u.email, u.phone
               FROM notifications n JOIN users u ON u.id = n.user_id
              WHERE n.status = 'queued' AND (n.next_attempt_at IS NULL OR n.next_attempt_at <= UTC_TIMESTAMP()) ORDER BY n.id LIMIT ?",
            [$limit],
        )->getResultArray();
    }

    public function markSent(int $id): void
    {
        $this->db->query("UPDATE notifications SET status = 'sent', sent_at = UTC_TIMESTAMP(), attempts = attempts + 1, next_attempt_at = NULL WHERE id = ?", [$id]);
    }

    /** Le message reste en file et repart après ce délai. */
    public function postpone(int $id, int $minutes): void
    {
        $this->db->query('UPDATE notifications SET attempts = attempts + 1, next_attempt_at = UTC_TIMESTAMP() + INTERVAL ? MINUTE WHERE id = ?', [$minutes, $id]);
    }

    /** Abandon définitif, après le dernier essai. */
    public function markFailed(int $id): void
    {
        $this->db->query("UPDATE notifications SET status = 'failed', attempts = attempts + 1, next_attempt_at = NULL WHERE id = ?", [$id]);
    }

    /** Retire de la file un message devenu inutile avant son envoi. */
    public function discard(int $id): void
    {
        $this->db->query("DELETE FROM notifications WHERE id = ? AND status = 'queued'", [$id]);
    }
}
