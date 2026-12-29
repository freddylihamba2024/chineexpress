<?php

namespace App\Modules\Notifications\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Libraries\Cast;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Notifications\Validation\NotificationRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use App\OpenApi\Shape;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

#[Shape('UnreadCount', ['unread' => 'int'])]
#[Shape('Recipients', ['recipients' => 'int'])]
final class NotificationController extends ApiController
{
    #[OA\Get(path: '/me/notifications', operationId: 'listMyNotifications', summary: 'Mes notifications', tags: ['Notifications'])]
    #[OA\QueryParameter(name: 'unread', description: '1 : non lues seulement', schema: new OA\Schema(type: 'integer', enum: [0, 1]))]
    #[Reply('Notification', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(NotificationService::create()->inbox($this->user()->id, $this->queryString('unread') === '1', $page, $perPage));
    }

    #[OA\Get(path: '/me/notifications/unread-count', operationId: 'countMyUnreadNotifications', summary: 'Nombre de notifications non lues', tags: ['Notifications'])]
    #[Reply('UnreadCount')]
    public function unreadCount(): ResponseInterface
    {
        return $this->respond(['unread' => NotificationService::create()->unreadCount($this->user()->id)]);
    }

    #[OA\Post(path: '/me/notifications/{id}/read', operationId: 'readNotification', summary: 'Marquer une notification comme lue', tags: ['Notifications'])]
    #[Reply]
    public function read(string $id): ResponseInterface
    {
        NotificationService::create()->markRead($this->user()->id, (int) $id);

        return $this->noContent();
    }

    #[OA\Post(path: '/me/notifications/read-all', operationId: 'readAllNotifications', summary: 'Tout marquer comme lu', tags: ['Notifications'])]
    #[Reply]
    public function readAll(): ResponseInterface
    {
        NotificationService::create()->markRead($this->user()->id);

        return $this->noContent();
    }

    #[OA\Post(path: '/admin/notifications', operationId: 'announce', summary: 'Écrire à un client ou à tous les clients', tags: ['Notifications'])]
    #[Body(NotificationRules::ANNOUNCE)]
    #[Reply('Recipients', 201)]
    public function announce(): ResponseInterface
    {
        $data = $this->validated(NotificationRules::ANNOUNCE);

        return $this->respond(['recipients' => NotificationService::create()->announce(Cast::int($data['user_id'] ?? null), $data['title'], $data['body'])], 201);
    }
}
