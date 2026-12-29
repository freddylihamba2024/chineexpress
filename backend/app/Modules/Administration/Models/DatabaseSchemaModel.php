<?php

namespace App\Modules\Administration\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

/** Lecture seule de l'état et de la structure de la base. */
class DatabaseSchemaModel extends BaseModel
{
    protected $table = 'information_schema.COLUMNS';

    public function isReachable(): bool
    {
        try {
            return $this->db->query('SELECT 1')->getRowArray() !== null;
        } catch (DatabaseException) {
            return false;
        }
    }

    public function serverVersion(): string
    {
        return $this->db->query('SELECT VERSION() AS version')->getRowArray()['version'];
    }

    /** @return array<string, list<string>> Colonnes par table */
    public function columnsByTable(): array
    {
        $rows = $this->db->query(
            'SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name
               FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE()
              ORDER BY TABLE_NAME, ORDINAL_POSITION',
        )->getResultArray();

        $tables = [];

        foreach ($rows as $row) {
            $tables[$row['table_name']][] = $row['column_name'];
        }

        return $tables;
    }
}
