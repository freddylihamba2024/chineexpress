<?php

namespace App\OpenApi;

use Attribute;
use OpenApi\Attributes as OA;

/** Réponse normale : #[Reply('Order')], #[Reply('Order[]')], #[Reply('Order', page: true)], #[Reply] pour 204. */
#[Attribute(Attribute::TARGET_METHOD)]
final class Reply extends OA\Response
{
    public function __construct(?string $type = null, int $status = 200, bool $page = false)
    {
        if ($type === null) {
            parent::__construct(response: 204, description: 'Fait');

            return;
        }

        $properties = [Types::property('data', $page ? $type . '[]' : $type)];

        if ($page) {
            $properties[] = new OA\Property(property: 'meta', ref: '#/components/schemas/PageMeta');
        }

        parent::__construct(
            response: $status,
            description: $status === 201 ? 'Créé' : 'Succès',
            content: new OA\JsonContent(properties: $properties, type: 'object'),
        );
    }
}
