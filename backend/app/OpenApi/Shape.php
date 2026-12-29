<?php

namespace App\OpenApi;

use Attribute;
use OpenApi\Attributes as OA;

/** Schéma d'une réponse, placé sur son DTO : #[Shape('Order', ['id' => 'int', 'total' => 'money'])]. */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class Shape extends OA\Schema
{
    /** @param array<string, string> $fields Voir Types::property() */
    public function __construct(string $schema, array $fields, ?string $extends = null)
    {
        $properties = array_map(Types::property(...), array_keys($fields), $fields);

        if ($extends === null) {
            parent::__construct(schema: $schema, required: array_keys($fields), properties: $properties, type: 'object');

            return;
        }

        parent::__construct(schema: $schema, type: 'object', allOf: [
            new OA\Schema(ref: '#/components/schemas/' . $extends),
            new OA\Schema(required: array_keys($fields), properties: $properties, type: 'object'),
        ]);
    }
}
