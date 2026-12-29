<?php

namespace App\Controllers\Api\V1;

use App\Libraries\OpenApiBuilder;
use CodeIgniter\HTTP\ResponseInterface;

/** Swagger UI, disponible hors production uniquement. */
final class DocsController extends ApiController
{
    public function ui(): string
    {
        return view('swagger');
    }

    public function spec(): ResponseInterface
    {
        return $this->response->setContentType('application/json')->setBody(OpenApiBuilder::toJson());
    }
}
