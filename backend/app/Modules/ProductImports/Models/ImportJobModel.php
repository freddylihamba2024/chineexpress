<?php

namespace App\Modules\ProductImports\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

class ImportJobModel extends BaseModel
{
    protected $table = 'catalog_import_jobs';

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageOfJobs(?string $status, ?string $origin, ?string $search, int $page, int $perPage): array
    {
        $builder = $this->listing();

        if ($status !== null) {
            $builder->where('j.status', $status);
        }

        if ($origin !== null) {
            $builder->where("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(j.raw_payload, '$.origin')), '') " . ($origin === 'csv' ? '=' : '<>') . " 'csv'", null, false);
        }

        if ($search !== null) {
            $like = $this->db->escape('%' . $this->db->escapeLikeString($search) . '%') . " ESCAPE '!'";
            $builder->groupStart()
                ->like('j.source_url', $search)->orLike('p.name', $search)
                // Le texte lu dans du JSON distingue les majuscules, sauf conversion.
                ->orWhere("CONVERT(JSON_UNQUOTE(JSON_EXTRACT(j.raw_payload, '$.title')) USING utf8mb4) COLLATE utf8mb4_unicode_ci LIKE {$like}", null, false)
                ->orWhere("CONCAT_WS(' ', u.first_name, u.last_name) LIKE {$like}", null, false)
                ->groupEnd();
        }

        return $this->pageOf($builder->orderBy('j.id', 'DESC'), $page, $perPage);
    }

    /** @return array<string, mixed>|null */
    public function findJob(int $id): ?array
    {
        return $this->listing()->where('j.id', $id)->get()->getRowArray();
    }

    /** @param array<string, mixed> $payload */
    public function open(string $url, int $platformId, int $userId, string $status, array $payload, ?string $error): int
    {
        return $this->insertRow([
            'source_url'    => $url,
            'platform_id'   => $platformId,
            'requested_by'  => $userId,
            'status'        => $status,
            'raw_payload'   => self::json($payload),
            'error_message' => $error,
        ]);
    }

    /** Import de la même page, encore à relire. */
    public function pendingIdFor(int $platformId, ?string $externalId, string $url): ?int
    {
        $row = $this->db->query(
            "SELECT id FROM catalog_import_jobs
              WHERE status = 'needs_review' AND platform_id = ? AND (source_url = ? OR JSON_UNQUOTE(JSON_EXTRACT(raw_payload, '$.external_product_id')) = ?) LIMIT 1",
            [$platformId, $url, $externalId],
        )->getRowArray();

        return $row === null ? null : (int) $row['id'];
    }

    /** @return bool Faux si une autre personne vient de traiter cet import */
    public function close(int $id, string $status, ?int $productId, ?string $error): bool
    {
        $this->db->query(
            "UPDATE catalog_import_jobs SET status = ?, imported_product_id = ?, error_message = ?, completed_at = UTC_TIMESTAMP() WHERE id = ? AND status = 'needs_review'",
            [$status, $productId, $error, $id],
        );

        return $this->db->affectedRows() === 1;
    }

    private function listing(): BaseBuilder
    {
        return $this->db->table('catalog_import_jobs j')
            ->select('j.*, e.code AS platform_code, e.name AS platform, u.first_name, u.last_name, p.name AS product_name')
            ->join('external_platforms e', 'e.id = j.platform_id', 'left')
            ->join('users u', 'u.id = j.requested_by', 'left')
            ->join('products p', 'p.id = j.imported_product_id', 'left');
    }
}
