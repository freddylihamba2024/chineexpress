<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\ActivityLogModel;
use CodeIgniter\HTTP\IncomingRequest;

/**
 * Journal des actions sensibles. Ne jamais y placer de mot de passe, jeton ou code.
 */
final class AuditService
{
    public function __construct(private readonly ActivityLogModel $logs)
    {
    }

    public static function create(): self
    {
        return new self(model(ActivityLogModel::class));
    }

    /**
     * @param array<string, mixed>|null $old
     * @param array<string, mixed>|null $new
     * @param int|null                  $actorId Par défaut, l'utilisateur de la requête
     */
    public function record(string $action, string $entityType, ?int $entityId, ?array $old = null, ?array $new = null, ?int $actorId = null): void
    {
        $request = service('request');
        $isHttp  = $request instanceof IncomingRequest;

        $this->logs->record([
            'user_id'     => $actorId ?? service('authContext')->idOrNull(),
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'old_values'  => $old === null ? null : json_encode($old, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'new_values'  => $new === null ? null : json_encode($new, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'ip_address'  => $isHttp ? $request->getIPAddress() : null,
            'user_agent'  => $isHttp ? mb_substr($request->getUserAgent()->getAgentString(), 0, 500) : null,
        ]);
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function page(?string $action, ?string $entityType, ?int $userId, ?string $search, int $page, int $perPage): array
    {
        $result = $this->logs->pageOfEntries($action, $entityType, $userId, $search, $page, $perPage);

        $result['rows'] = array_map(static fn (array $row): array => [
            'id'          => (int) $row['id'],
            'action'      => $row['action'],
            'entity_type' => $row['entity_type'],
            'entity_id'   => $row['entity_id'] === null ? null : (int) $row['entity_id'],
            'old_values'  => $row['old_values'] === null ? null : json_decode($row['old_values'], true),
            'new_values'  => $row['new_values'] === null ? null : json_decode($row['new_values'], true),
            'ip_address'  => $row['ip_address'],
            'created_at'  => $row['created_at'],
            'user'        => $row['user_id'] === null ? null : [
                'id'   => (int) $row['user_id'],
                'name' => trim($row['first_name'] . ' ' . $row['last_name']),
            ],
        ], $result['rows']);

        return $result;
    }
}
