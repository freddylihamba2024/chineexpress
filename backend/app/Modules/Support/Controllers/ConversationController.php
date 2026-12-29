<?php

namespace App\Modules\Support\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Libraries\Cast;
use App\Modules\Support\Services\ConversationService;
use App\Modules\Support\Validation\ConversationRules;
use App\OpenApi\Body;
use App\OpenApi\Reply;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

/** Conversations vues par le client. */
final class ConversationController extends ApiController
{
    #[OA\Get(path: '/me/conversations', operationId: 'myConversations', summary: 'Mes conversations', tags: ['Support'])]
    #[Reply('Conversation', page: true)]
    public function index(): ResponseInterface
    {
        ['page' => $page, 'per_page' => $perPage] = $this->pagination();

        return $this->respondPage(ConversationService::create()->pageForCustomer($this->user()->id, $page, $perPage));
    }

    #[OA\Post(path: '/me/conversations', operationId: 'openConversation', summary: 'Écrire au support', tags: ['Support'])]
    #[Body(ConversationRules::OPEN, files: ['file?'])]
    #[Reply('MessageThread', 201)]
    public function create(): ResponseInterface
    {
        $data    = $this->validated(ConversationRules::OPEN);
        $service = ConversationService::create();
        $id      = $service->open($this->user()->id, $data['subject'], $data['message'], Cast::int($data['order_id']), $this->optionalFile('file'));

        return $this->respond($service->threadForCustomer($id, $this->user()->id), 201);
    }

    #[OA\Get(path: '/me/conversations/{id}', operationId: 'myConversation', summary: 'Lire une conversation, 50 messages à la fois', tags: ['Support'])]
    #[OA\QueryParameter(name: 'before', description: 'Messages plus anciens que cet identifiant', schema: new OA\Schema(type: 'integer'))]
    #[Reply('MessageThread')]
    public function show(string $id): ResponseInterface
    {
        return $this->respond(ConversationService::create()->threadForCustomer((int) $id, $this->user()->id, $this->queryId('before')));
    }

    #[OA\Post(path: '/me/conversations/{id}/messages', operationId: 'sendMessage', summary: 'Répondre', tags: ['Support'])]
    #[Body(ConversationRules::MESSAGE, files: ['file?'])]
    #[Reply('MessageThread', 201)]
    public function reply(string $id): ResponseInterface
    {
        $service = ConversationService::create();
        $service->writeAsCustomer((int) $id, $this->user()->id, $this->validated(ConversationRules::MESSAGE)['message'], $this->optionalFile('file'));

        return $this->respond($service->threadForCustomer((int) $id, $this->user()->id), 201);
    }
}
