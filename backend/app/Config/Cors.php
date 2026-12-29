<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Cors extends BaseConfig
{
    /** @var array<string, mixed> */
    public array $default = [
        'allowedOrigins'         => [],
        'allowedOriginsPatterns' => [],
        // Nécessaire au cookie HttpOnly du refresh token.
        'supportsCredentials' => true,
        'allowedHeaders'      => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With'],
        'exposedHeaders'      => ['X-Request-Id'],
        'allowedMethods'      => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
        'maxAge'              => 7200,
    ];

    public function __construct()
    {
        parent::__construct();

        // Liste séparée par des virgules, ex. : https://app.exemple.com,https://admin.exemple.com
        $origins = array_map('trim', explode(',', (string) env('api.corsOrigins', '')));

        $this->default['allowedOrigins'] = array_values(array_filter($origins));
    }
}
