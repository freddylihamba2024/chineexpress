<?php

namespace App\Modules\Support\Services;

use App\Exceptions\ApiException;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Attachments\Enums\AttachedTo;
use App\Modules\Attachments\Enums\Visibility;
use App\Modules\Attachments\Services\AttachmentService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Support\DTO\ConversationData;
use App\Modules\Support\Enums\ConversationStatus;
use App\Modules\Support\Models\ConversationModel;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\HTTP\Files\UploadedFile;

final class ConversationService
{
    private const PAGE = 50;

    public function __construct(
        private readonly ConversationModel $conversations,
        private readonly AttachmentService $files,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(model(ConversationModel::class), AttachmentService::create(), NotificationService::create(), AuditService::create());
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageForCustomer(int $customerId, int $page, int $perPage): array
    {
        $result         = $this->conversations->pageForCustomer($customerId, $page, $perPage);
        $result['rows'] = array_map(ConversationData::forCustomer(...), $result['rows']);

        return $result;
    }

    /**
     * @param array{status: ?string, search: ?string, assigned_to: ?int} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageForStaff(array $filters, int $page, int $perPage): array
    {
        $result         = $this->conversations->pageForStaff($filters, $page, $perPage);
        $result['rows'] = array_map(ConversationData::forStaff(...), $result['rows']);

        return $result;
    }

    /** @return array{conversation: array<string, mixed>, messages: list<array<string, mixed>>} Les messages de l'équipe deviennent lus */
    public function threadForCustomer(int $id, int $customerId, ?int $beforeId = null): array
    {
        $this->owned($id, $customerId);
        $this->conversations->markRead($id, 'staff');

        return ['conversation' => ConversationData::forCustomer($this->owned($id, $customerId)), 'messages' => $this->messages($id, $beforeId)];
    }

    /** @return array{conversation: array<string, mixed>, messages: list<array<string, mixed>>} */
    public function threadForStaff(int $id, ?int $beforeId = null): array
    {
        $this->find($id);
        $this->conversations->markRead($id, 'customer');

        return ['conversation' => ConversationData::forStaff($this->find($id)), 'messages' => $this->messages($id, $beforeId)];
    }

    /** Ouverte par le client, ou en son nom (motif de refus d'un devis). */
    public function open(int $customerId, string $subject, string $message, ?int $orderId = null, ?UploadedFile $file = null): int
    {
        if ($orderId !== null) {
            OrderService::create()->assertOwned($orderId, $customerId);
        }

        return $this->conversations->atomic(function () use ($customerId, $subject, $message, $orderId, $file): int {
            $id = $this->conversations->open($customerId, $orderId, mb_substr(trim($subject), 0, 200));
            $this->post($id, $customerId, 'customer', $message, $file);
            $this->notifications->notifyTeam('support.reply', 'Nouveau message client', mb_strimwidth($message, 0, 200, '…'), 'conversation', $id);

            return $id;
        });
    }

    public function writeAsCustomer(int $id, int $customerId, string $message, ?UploadedFile $file): void
    {
        $conversation = $this->owned($id, $customerId);

        $this->conversations->atomic(function () use ($id, $customerId, $message, $file, $conversation): void {
            $this->post($id, $customerId, 'customer', $message, $file);
            $this->conversations->change($id, ['status' => ConversationStatus::Open->value, 'updated_at' => gmdate('Y-m-d H:i:s')]);

            if ($conversation['assigned_to'] === null) {
                $this->notifications->notifyTeam('support.reply', 'Nouveau message client', mb_strimwidth($message, 0, 200, '…'), 'conversation', $id);
            } else {
                $this->notifications->notify((int) $conversation['assigned_to'], 'Nouveau message client', mb_strimwidth($message, 0, 200, '…'), 'conversation', $id);
            }
        });
    }

    public function writeAsStaff(int $id, int $staffId, string $message, ?UploadedFile $file): void
    {
        $conversation = $this->find($id);

        $this->conversations->atomic(function () use ($id, $staffId, $message, $file, $conversation): void {
            $this->post($id, $staffId, 'staff', $message, $file);
            $this->conversations->change($id, [
                'status'      => ConversationStatus::Pending->value,
                'assigned_to' => $conversation['assigned_to'] ?? $staffId,
                'updated_at'  => gmdate('Y-m-d H:i:s'),
            ]);
            $this->notifications->notify((int) $conversation['customer_id'], 'Réponse à votre message', mb_strimwidth($message, 0, 200, '…'), 'conversation', $id);
        });
    }

    public function assign(int $id, ?int $staffId): void
    {
        $before = $this->find($id)['assigned_to'];

        if ($staffId !== null) {
            AccountService::create()->assertCanHandle($staffId, 'support.reply', 'assigned_to');
        }

        $this->conversations->change($id, ['assigned_to' => $staffId]);
        $this->audit->record('conversation.assigned', 'conversation', $id, ['assigned_to' => $before], ['assigned_to' => $staffId]);
    }

    public function changeStatus(int $id, ConversationStatus $status): void
    {
        $before = $this->find($id)['status'];
        $this->conversations->change($id, ['status' => $status->value]);
        $this->audit->record('conversation.status_changed', 'conversation', $id, ['status' => $before], ['status' => $status->value]);
    }

    private function post(int $id, int $senderId, string $senderType, string $message, ?UploadedFile $file): void
    {
        $url = $file === null ? null : $this->files->attach($file, AttachedTo::Conversation, $id, Visibility::Customer, $senderId)['url'];
        $this->conversations->addMessage($id, $senderId, $senderType, trim($message), $url);
    }

    /** @return list<array<string, mixed>> */
    private function messages(int $id, ?int $beforeId): array
    {
        return array_map(ConversationData::message(...), $this->conversations->messages($id, $beforeId, self::PAGE));
    }

    /** @return array<string, mixed> */
    private function owned(int $id, int $customerId): array
    {
        $row = $this->conversations->findConversation($id, 'staff');

        return $row !== null && (int) $row['customer_id'] === $customerId ? $row : throw ApiException::notFound('Conversation introuvable.');
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->conversations->findConversation($id, 'customer') ?? throw ApiException::notFound('Conversation introuvable.');
    }
}
