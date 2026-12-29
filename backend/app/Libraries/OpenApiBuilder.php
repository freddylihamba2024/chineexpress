<?php

namespace App\Libraries;

use OpenApi\Generator;

final class OpenApiBuilder
{
    /** Préfixes de routes qui exigent une session. */
    private const PRIVATE_PATHS = '#^/(me|admin|partner|files)(/|$)#';

    public static function toJson(): string
    {
        $openApi = (new Generator())->generate([
            APPPATH . 'Controllers/Api',
            ...(glob(APPPATH . 'Modules/*/{Controllers,DTO}', GLOB_ONLYDIR | GLOB_BRACE) ?: []),
        ]);

        $spec = json_decode($openApi?->toJson() ?? '{}', true, flags: JSON_THROW_ON_ERROR);

        foreach ($spec['paths'] ?? [] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                $spec['paths'][$path][$method] = self::complete($path, $operation);
            }
        }

        return json_encode($spec, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Ajoute ce qui se déduit de la route, pour ne pas le répéter dans chaque contrôleur.
     *
     * @param array<string, mixed> $operation
     *
     * @return array<string, mixed>
     */
    private static function complete(string $path, array $operation): array
    {
        $parameters = array_column($operation['parameters'] ?? [], null, 'name');

        preg_match_all('/\{(\w+)}/', $path, $matches);

        foreach ($matches[1] as $name) {
            $parameters[$name] ??= ['name' => $name, 'in' => 'path', 'required' => true, 'schema' => ['type' => $name === 'id' || str_ends_with($name, 'Id') ? 'integer' : 'string']];
        }

        if (isset($operation['responses']['200']['content']['application/json']['schema']['properties']['meta'])) {
            $parameters['page']     ??= ['name' => 'page', 'in' => 'query', 'schema' => ['type' => 'integer', 'default' => 1]];
            $parameters['per_page'] ??= ['name' => 'per_page', 'in' => 'query', 'schema' => ['type' => 'integer', 'default' => 20, 'maximum' => 100]];
        }

        if ($parameters !== []) {
            $operation['parameters'] = array_values($parameters);
        }

        if (preg_match(self::PRIVATE_PATHS, $path) === 1) {
            $operation['security'] = [['bearerAuth' => []]];
        }

        $operation['responses'] += ['default' => ['$ref' => '#/components/responses/Error']];

        return $operation;
    }
}
