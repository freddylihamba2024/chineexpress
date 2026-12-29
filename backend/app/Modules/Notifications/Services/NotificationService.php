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
    /** Minutes d'attente avant chaque nouvel essai. Le message est abandonné après le dernier. */
    private const RETRY_AFTER = [5, 30, 120, 720];

    public function __construct(private readonly NotificationModel $notifications, private readonly AuditService $audit)
    {
    }

    public static function create(): self
    {
        return new self(model(NotificationModel::class), AuditService::create());
    }

    /**
     * @param string             $targetType Objet à ouvrir : inquiry, quote, order, payment, purchase, conversation
     * @param EmailTemplate|null $template   Mise en forme de l'e-mail ; sans elle, le titre et le texte suffisent
     */
    public function notify(int $userId, string $title, string $body, string $targetType, int $targetId, ?EmailTemplate $template = null): void
    {
        $this->deliver($userId, $title, $body, ['type' => $targetType, 'id' => $targetId], $template);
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

    /** @return array{sent: int, postponed: int, failed: int} Reportés : un nouvel essai est prévu */
    public function dispatchQueue(int $limit = 100): array
    {
        $count = ['sent' => 0, 'postponed' => 0, 'failed' => 0];

        if (! $this->notifications->acquireSendLock()) {
            return $count;
        }

        try {
            foreach ($this->notifications->queued($limit) as $row) {
                $id       = (int) $row['id'];
                $data     = Cast::json($row['data']) ?? [];
                $template = EmailTemplate::tryFrom($data['template'] ?? '');

                if ($template !== null && ! $template->isStillUseful((int) $data['id'])) {
                    $this->notifications->discard($id);

                    continue;
                }

                $sent = $row['channel'] === 'email'
                    ? $this->sendEmail($row, $template, (int) ($data['id'] ?? 0))
                    : (new WhatsApp())->sendNotification($row['phone'], $row['title'], $row['body']);

                $count[$this->settle($id, $sent, (int) $row['attempts'])]++;
            }
        } finally {
            $this->notifications->releaseSendLock();
        }

        return $count;
    }

    /**
     * @param int $attempts Essais déjà faits avant celui-ci
     *
     * @return 'failed'|'postponed'|'sent'
     */
    private function settle(int $id, bool $sent, int $attempts): string
    {
        if ($sent) {
            $this->notifications->markSent($id);

            return 'sent';
        }

        $wait = self::RETRY_AFTER[$attempts] ?? null;

        if ($wait !== null) {
            $this->notifications->postpone($id, $wait);

            return 'postponed';
        }

        $this->notifications->markFailed($id);
        log_message('error', "Notification n° {$id} abandonnée après " . ($attempts + 1) . ' essais.');

        return 'failed';
    }

    /** @param array<string, mixed> $row */
    private function sendEmail(array $row, ?EmailTemplate $template, int $targetId): bool
    {
        if ($template !== null) {
            try {
                return (new Mailer())->sendMessage((string) $row['email'], $template->compose($targetId));
            } catch (Throwable $e) {
                // Un message simple vaut mieux qu'une file bloquée ou qu'une demande ignorée.
                log_message('error', "E-mail {$template->value} n° {$targetId} envoyé sans mise en forme : {$e}");
            }
        }

        return (new Mailer())->send((string) $row['email'], $row['title'], "Bonjour {$row['first_name']},\n\n{$row['body']}");
    }

    /** @param array{type: string, id: int}|null $target */
    private function deliver(int $userId, string $title, string $body, ?array $target, ?EmailTemplate $template = null): void
    {
        $this->notifications->addInApp($userId, $title, $body, $target);
        $queued = $template === null ? $target : ($target ?? []) + ['template' => $template->value];

        if (Mailer::isAvailable()) {
            $this->notifications->queueEmail($userId, $title, $body, $queued);
        }

        if (WhatsApp::canNotify()) {
            $this->notifications->queueWhatsApp($userId, $title, $body, $queued);
        }
    }
}
