<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\DatabaseSchemaModel;

final class HealthService
{
    public function __construct(private readonly DatabaseSchemaModel $schema)
    {
    }

    /** @return array{status: string, database: string} */
    public function status(): array
    {
        $databaseUp = $this->schema->isReachable();

        return [
            'status'   => $databaseUp ? 'ok' : 'degraded',
            'database' => $databaseUp ? 'up' : 'down',
        ];
    }
}
