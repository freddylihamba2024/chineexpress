<?php

namespace App\Modules\Notifications\Services;

use App\Libraries\Cast;
use App\Libraries\Messaging\Mailer;
use App\Libraries\Messaging\WhatsApp;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Notifications\DTO\NotificationData;
use App\Modules\Notifications\Enums\EmailTemplate;
use App\Modules\Notifications\Models\NotificationModel;
use App\Modules\Users\Services\AccountService;
use Throwable;

/**
 * Notifications dans l'application, immédiates, et par e-mail ou WhatsApp, mises en file.
 * Un envoi lent ou en panne ne bloque donc jamais une commande ou un paiement.
 */
final class NotificationService
{
    public function __construct(private readonly NotificationModel $notifications, private readonly AuditService $audit)
    {
    }

    public static function create(): self
    {
        return new self(model(NotificationModel::class), AuditService::create());
    }

    /** @param string $targetType Objet à ouvrir : inquiry, quote, order, payment, purchase, conversation */
    public function notify(int $userId, string $title, string $body, string $targetType, int $targetId): void
    {
        $this->deliver($userId, $title, $body, ['type' => $targetType, 'id' => $targetId]);
    }

    public function notifyTeam(string $permission, string $title, string $body, string $targetType, int $targetId): void
    {
        $this->notifications->addInAppForPermission($permission, $title, $body, ['type' => $targetType, 'id' => $targetId]);
    }

    /** E-mail mis en forme à toute l'équipe qui a cette permission. Le titre et le texte servent de secours. */
    public function emailTeam(string $permission, EmailTemplate $template, string $title, string $body, string $targetType, int $targetId): void
    {
        if (Mailer::isAvailable()) {
            $this->notifications->queueEmailForPermission($permission, $title, $body, ['type' => $targetType, 'id' => $targetId, 'template' => $template->value]);
        }
    }

    /** E-mail mis en forme à une personne. Sans effet si son compte n'a pas d'adresse. */
    public function emailUser(int $userId, EmailTemplate $template, string $title, string $body, string $targetType, int $targetId): void
    {
        if (Mailer::isAvailable()) {
            $this->notifications->queueEmail($userId, $title, $body, ['type' => $targetType, 'id' => $targetId, 'template' => $template->value]);
        }
    }

    /**
     * Message libre de l'administration.
     *
     * @param int|null $userId Null : tous les clients actifs, dans l'application seulement
     */
    public function announce(?int $userId, string $title, string $body): int
    {
        $count = 1;

        if ($userId === null) {
            $count = $this->notifications->addInAppForAllCustomers($title, $body);
        } else {
            AccountService::create()->customerProfile($userId);
            $this->deliver($userId, $title, $body, null);
        }

        $this->audit->record('notification.sent', 'user', $userId, null, ['title' => $title, 'recipients' => $count]);

        return $count;
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function inbox(int $userId, bool $unreadOnly, int $page, int $perPage): array
    {
        $result         = $this->notifications->inbox($userId, $unreadOnly, $page, $perPage);
        $result['rows'] = array_map(NotificationData::from(...), $result['rows']);

        return $result;
    }

    public function unreadCount(int $userId): int
    {
        return $this->notifications->unreadCount($userId);
    }

    public function markRead(int $userId, ?int $id = null): void
    {
        $this->notifications->markRead($userId, $id);
    }

    /** @return array{sent: int, failed: int} */
    public function dispatchQueue(int $limit = 100): array
    {
        $count = ['sent' => 0, 'failed' => 0];

        if (! $this->notifications->acquireSendLock()) {
            return $count;
        }

        try {
            foreach ($this->notifications->queued($limit) as $row) {
                $sent = $row['channel'] === 'email'
                    ? $this->sendEmail($row)
                    : (new WhatsApp())->sendNotification($row['phone'], $row['title'], $row['body']);

                $this->notifications->markDispatched((int) $row['id'], $sent);
                $count[$sent ? 'sent' : 'failed']++;
            }
        } finally {
            $this->notifications->releaseSendLock();
        }

        return $count;
    }

    /** @param array<string, mixed> $row */
    private function sendEmail(array $row): bool
    {
        $data     = Cast::json($row['data']) ?? [];
        $template = EmailTemplate::tryFrom($data['template'] ?? '');

        if ($template !== null) {
            try {
                return (new Mailer())->sendMessage((string) $row['email'], $template->compose((int) $data['id']));
            } catch (Throwable $e) {
                // Un message simple vaut mieux qu'une file bloquée ou qu'une demande ignorée.
                log_message('error', "E-mail {$template->value} n° {$data['id']} envoyé sans mise en forme : {$e}");
            }
        }

        return (new Mailer())->send((string) $row['email'], $row['title'], "Bonjour {$row['first_name']},\n\n{$row['body']}");
    }

    /** @param array{type: string, id: int}|null $target */
    private function deliver(int $userId, string $title, string $body, ?array $target): void
    {
        $this->notifications->addInApp($userId, $title, $body, $target);

        if (Mailer::isAvailable()) {
            $this->notifications->queueEmail($userId, $title, $body, $target);
        }

        if (WhatsApp::canNotify()) {
            $this->notifications->queueWhatsApp($userId, $title, $body, $target);
        }
    }
}
