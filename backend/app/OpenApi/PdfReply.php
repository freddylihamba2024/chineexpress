<?php

namespace App\OpenApi;

use Attribute;
use OpenApi\Attributes as OA;

/** Réponse en fichier PDF : #[PdfReply]. */
#[Attribute(Attribute::TARGET_METHOD)]
final class PdfReply extends OA\Response
{
    public function __construct()
    {
        parent::__construct(
            response: 200,
            description: 'Document PDF',
            content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary')),
        );
    }
}
