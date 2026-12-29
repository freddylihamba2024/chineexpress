<?php

namespace App\Modules\Administration\Models;

use App\Models\BaseModel;

class ActivityLogModel extends BaseModel
{
    protected $table = 'activity_logs';

    /** @param array<string, mixed> $entry */
    public function record(array $entry): void
    {
        $this->db->table('activity_logs')->insert($entry);
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageOfEntries(?string $action, ?string $entityType, ?int $userId, ?string $search, int $page, int $perPage): array
    {
        $builder = $this->db->table('activity_logs l')->join('users u', 'u.id = l.user_id', 'left');

        foreach (['l.action' => $action, 'l.entity_type' => $entityType, 'l.user_id' => $userId] as $column => $value) {
            if ($value !== null) {
                $builder->where($column, $value);
            }
        }

        if ($search !== null) {
            $like = $this->db->escape('%' . $this->db->escapeLikeString($search) . '%') . " ESCAPE '!'";
            $builder->groupStart()->where("CONCAT_WS(' ', u.first_name, u.last_name) LIKE {$like}", null, false);

            // Le texte JSON distingue les majuscules, sauf conversion.
            foreach (['l.old_values', 'l.new_values'] as $column) {
                $builder->orWhere("CONVERT({$column} USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$like}", null, false);
            }

            if (ctype_digit($search)) {
                $builder->orWhere('l.entity_id', $search);
            }

            $builder->groupEnd();
        }

        $total = $builder->countAllResults(false);
        $rows  = $builder
            ->select('l.id, l.action, l.entity_type, l.entity_id, l.old_values, l.new_values, l.ip_address, l.created_at, l.user_id, u.first_name, u.last_name')
            ->orderBy('l.id', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()->getResultArray();

        return ['rows' => $rows, 'total' => $total];
    }
}
