<?php

namespace App\Commands;

use App\Modules\Administration\Models\DatabaseSchemaModel;
use App\Modules\Administration\Services\SchemaCheckService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Commande en lecture seule : ne modifie jamais la base. */
final class CheckSchema extends BaseCommand
{
    protected $group       = 'Chine Express';
    protected $name        = 'schema:check';
    protected $description = 'Compare la base réelle à la référence de docs/database (lecture seule).';

    public function run(array $params): int
    {
        $model = model(DatabaseSchemaModel::class);

        if (! $model->isReachable()) {
            CLI::error('Base inaccessible. Vérifiez les paramètres database.default.* du fichier .env.');

            return EXIT_ERROR;
        }

        $report = (new SchemaCheckService($model))->compare(SchemaCheckService::referenceSql());

        CLI::write('MySQL ' . $model->serverVersion() . " - {$report['expected_tables']} tables attendues");

        $labels = [
            'missing_tables'  => 'Tables manquantes',
            'missing_columns' => 'Colonnes manquantes',
            'extra_tables'    => 'Tables supplémentaires',
            'extra_columns'   => 'Colonnes supplémentaires',
        ];

        foreach ($labels as $key => $label) {
            CLI::write("{$label} : " . ($report[$key] === [] ? 'aucune' : implode(', ', $report[$key])));
        }

        return $report['missing_tables'] === [] && $report['missing_columns'] === [] ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
