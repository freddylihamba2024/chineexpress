<?php

namespace App\Modules\Support\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Libraries\Cast;
use App\Modules\Support\Enums\ConversationStatus;
use App\Modules\Support\Services\ConversationService;
use App\Modules\Support\Validation\ConversationRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class StaffConversationController extends ApiController
{
    #[OA\Get(path: '/admin/conversations', operationId: 'listConversations', summary: 'Conversations des clients', tags: ['Support'])]
    #[OA\QueryParameter(name: 'status', schema: new OA\Schema(type: 'string', enum: ConversationStatus::class))]
    #[OA\QueryParameter(name: 'search', schema: new OA\Schema(type: 'string'))]
    #[OA\QueryParameter(name: 'assigned_to', schema: new OA\Schema(type: 'integer'))]
    #[Reply('StaffConversation', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(ConversationService::create()->pageForStaff([
            'status'      => $this->queryEnum('status', ConversationStatus::class),
            'search'      => $this->queryString('search'),
            'assigned_to' => $this->queryId('assigned_to'),
        ], $page, $perPage));
    }

    #[OA\Get(path: '/admin/conversations/{id}', operationId: 'getConversation', summary: 'Lire une conversation, 50 messages à la fois', tags: ['Support'])]
    #[OA\QueryParameter(name: 'before', description: 'Messages plus anciens que cet identifiant', schema: new OA\Schema(type: 'integer'))]
    #[Reply('StaffMessageThread')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(ConversationService::create()->threadForStaff((int) $id, $this->queryId('before')));
    }

    #[OA\Post(path: '/admin/conversations/{id}/messages', operationId: 'replyToCustomer', summary: 'Répondre au client', tags: ['Support'])]
    #[Body(ConversationRules::MESSAGE, files: ['file?'])]
    #[Reply('StaffMessageThread', 201)]
    public function reply(string $id): ResponseInterface
    {
        $service = ConversationService::create();
        $service->writeAsStaff((int) $id, $this->user()->id, $this->validated(ConversationRules::MESSAGE)['message'], $this->optionalFile('file'));

        return $this->respond($service->threadForStaff((int) $id), 201);
    }

    #[OA\Put(path: '/admin/conversations/{id}/assignment', operationId: 'assignConversation', summary: 'Confier la conversation', tags: ['Support'])]
    #[Body(ConversationRules::ASSIGN)]
    #[Reply('StaffMessageThread')]
    public function assign(string $id): ResponseInterface
    {
        ConversationService::create()->assign((int) $id, Cast::int($this->validated(ConversationRules::ASSIGN)['assigned_to']));

        return $this->show($id);
    }

    #[OA\Put(path: '/admin/conversations/{id}/status', operationId: 'changeConversationStatus', summary: 'Clore ou rouvrir', tags: ['Support'])]
    #[Body(ConversationRules::STATUS)]
    #[Reply('StaffMessageThread')]
    public function changeStatus(string $id): ResponseInterface
    {
        ConversationService::create()->changeStatus((int) $id, ConversationStatus::from($this->validated(ConversationRules::STATUS)['status']));

        return $this->show($id);
    }
}
