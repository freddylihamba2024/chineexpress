<?php

namespace App\OpenApi;

use Attribute;
use OpenApi\Attributes as OA;

/** Corps de requête décrit à partir des règles de validation : la documentation ne peut pas s'en écarter. */
#[Attribute(Attribute::TARGET_METHOD)]
final class Body extends OA\RequestBody
{
    /**
     * @param array<string, mixed>                $rules
     * @param array<string, array<string, mixed>> $lists Même format que ApiController::validated()
     * @param list<string>                        $files Fichiers : la requête devient multipart ; « nom? » : facultatif
     */
    public function __construct(array $rules = [], array $lists = [], array $files = [])
    {
        [$properties, $required] = Types::fromRules($rules);

        foreach ($lists as $name => $itemRules) {
            [$itemProperties, $itemRequired] = Types::fromRules($itemRules);

            $properties[] = new OA\Property(
                property: rtrim($name, '?'),
                type: 'array',
                items: new OA\Items(required: $itemRequired ?: null, properties: $itemProperties, type: 'object'),
            );

            if (! str_ends_with($name, '?')) {
                $required[] = $name;
            }
        }

        foreach ($files as $name) {
            $properties[] = new OA\Property(property: rtrim($name, '?'), description: 'JPEG, PNG, WebP ou PDF, 8 Mo au plus', type: 'string', format: 'binary');

            if (! str_ends_with($name, '?')) {
                $required[] = $name;
            }
        }

        $schema = ['required' => $required ?: null, 'properties' => $properties, 'type' => 'object'];

        parent::__construct(
            required: true,
            content: $files === []
                ? new OA\JsonContent(...$schema)
                : new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(...$schema)),
        );
    }
}
