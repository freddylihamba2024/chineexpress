<?php

namespace App\Commands;

use App\Libraries\OpenApiBuilder;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class GenerateOpenApi extends BaseCommand
{
    protected $group       = 'Chine Express';
    protected $name        = 'openapi:generate';
    protected $description = 'Génère docs/api/openapi.json.';

    public function run(array $params): int
    {
        $path = ROOTPATH . '../docs/api/openapi.json';

        if (file_put_contents($path, OpenApiBuilder::toJson() . PHP_EOL) === false) {
            CLI::error("Écriture impossible : {$path}");

            return EXIT_ERROR;
        }

        CLI::write('Documentation générée : docs/api/openapi.json', 'green');

        return EXIT_SUCCESS;
    }
}
