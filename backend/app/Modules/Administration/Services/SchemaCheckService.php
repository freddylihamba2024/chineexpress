<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\DatabaseSchemaModel;

/** Compare la base réelle au schéma SQL de référence. */
final class SchemaCheckService
{
    /** Schéma initial puis migrations. */
    private const REFERENCES = ['schema.sql', 'migrations-lot1.sql', 'migrations-lot2.sql', 'migrations-lot3.sql', 'migrations-lot4.sql', 'migrations-lot5.sql', 'migrations-lot6.sql'];

    /** Suivi des migrations de CodeIgniter. */
    private const IGNORED_TABLES = ['migrations' => true];

    public function __construct(private readonly DatabaseSchemaModel $schema)
    {
    }

    /**
     * @return array{expected_tables: int, missing_tables: list<string>, extra_tables: list<string>, missing_columns: list<string>, extra_columns: list<string>}
     */
    public function compare(string $referenceSql): array
    {
        $expected = self::parse($referenceSql);
        $actual   = array_diff_key($this->schema->columnsByTable(), self::IGNORED_TABLES);

        $missingColumns = $extraColumns = [];

        foreach (array_intersect_key($expected, $actual) as $table => $columns) {
            foreach (array_diff($columns, $actual[$table]) as $column) {
                $missingColumns[] = "{$table}.{$column}";
            }

            foreach (array_diff($actual[$table], $columns) as $column) {
                $extraColumns[] = "{$table}.{$column}";
            }
        }

        return [
            'expected_tables' => count($expected),
            'missing_tables'  => array_keys(array_diff_key($expected, $actual)),
            'extra_tables'    => array_keys(array_diff_key($actual, $expected)),
            'missing_columns' => $missingColumns,
            'extra_columns'   => $extraColumns,
        ];
    }

    public static function referenceSql(): string
    {
        return implode("\n", array_map(
            static fn (string $file): string => (string) file_get_contents(ROOTPATH . '../docs/database/' . $file),
            self::REFERENCES,
        ));
    }

    /** @return array<string, list<string>> */
    public static function parse(string $sql): array
    {
        preg_match_all('/CREATE TABLE (\w+) \((.*?)\n\) ENGINE/s', $sql, $matches, PREG_SET_ORDER);

        $tables = [];

        foreach ($matches as [, $table, $body]) {
            foreach (explode("\n", trim($body)) as $line) {
                $name = strtok(trim($line), ' ');

                if ($name !== false && preg_match('/^[a-z]\w*$/', $name) === 1) {
                    $tables[$table][] = $name;
                }
            }
        }

        preg_match_all('/ALTER TABLE (\w+)\s(.*?);/s', $sql, $alterations, PREG_SET_ORDER);

        foreach ($alterations as [, $table, $body]) {
            preg_match_all('/ADD COLUMN (\w+)/', $body, $columns);
            array_push($tables[$table], ...$columns[1]);
        }

        return $tables;
    }
}
