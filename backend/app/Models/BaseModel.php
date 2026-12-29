<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use Throwable;

/**
 * Base de tous les modèles.
 *
 * RÈGLE D'ARCHITECTURE : toutes les requêtes et tout le SQL vivent dans les
 * modèles, sous forme de méthodes nommées selon l'intention (findForCustomer(),
 * sumConfirmedPayments()...). Les services n'appellent que ces méthodes.
 */
abstract class BaseModel extends Model
{
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $protectFields    = true;

    // Les dates sont gérées par MySQL (DEFAULT / ON UPDATE CURRENT_TIMESTAMP).
    protected $useTimestamps = false;

    /**
     * Exécute plusieurs écritures de façon atomique, y compris sur d'autres modèles.
     *
     * @template T
     *
     * @param callable(): T $operations
     *
     * @return T
     */
    public function atomic(callable $operations): mixed
    {
        $this->db->transException(true)->transBegin();

        try {
            $result = $operations();
            $this->db->transCommit();

            return $result;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    protected function pageOf(BaseBuilder $builder, int $page, int $perPage): array
    {
        return [
            'total' => $builder->countAllResults(false),
            'rows'  => $builder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray(),
        ];
    }

    /**
     * Crée une ligne dont la référence dérive de l'identifiant : CE-2026-000042. À appeler dans une transaction.
     *
     * @param array<string, mixed> $data
     */
    protected function insertNumbered(string $column, string $prefix, array $data): int
    {
        // Valeur provisoire unique, remplacée dès que l'identifiant est connu.
        $this->db->table($this->table)->insert([$column => bin2hex(random_bytes(16))] + $data);
        $id = (int) $this->db->insertID();

        $this->db->query(
            "UPDATE {$this->table} SET {$column} = CONCAT(?, '-', YEAR(UTC_TIMESTAMP()), '-', LPAD(id, 6, '0')) WHERE id = ?",
            [$prefix, $id],
        );

        return $id;
    }

    /** @param array<string, mixed> $data */
    protected function insertRow(array $data): int
    {
        $this->db->table($this->table)->insert($data);

        return (int) $this->db->insertID();
    }

    /** @param array<string, mixed> $data */
    protected function updateRow(int $id, array $data): void
    {
        $this->db->table($this->table)->where('id', $id)->update($data);
    }

    /** Écrit un tableau PHP dans une colonne JSON ; null reste null. */
    protected static function json(?array $value): ?string
    {
        return $value === null || $value === [] ? null : json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
