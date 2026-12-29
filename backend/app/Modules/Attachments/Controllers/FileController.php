<?php

namespace App\Modules\Attachments\Controllers;

use App\Controllers\Api\V1\ApiController;
use App\Modules\Attachments\Services\AttachmentService;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

final class FileController extends ApiController
{
    #[OA\Get(path: '/files/{id}', operationId: 'downloadFile', summary: 'Lire un fichier joint', tags: ['Fichiers'])]
    #[OA\Response(response: 200, description: 'Contenu du fichier', content: new OA\MediaType(mediaType: 'application/octet-stream', schema: new OA\Schema(type: 'string', format: 'binary')))]
    public function show(string $id): ResponseInterface
    {
        $file = AttachmentService::create()->open((int) $id, $this->user());

        return $this->response
            ->removeHeader('Cache-Control')
            ->setHeader('Content-Type', $file['mime_type'])
            ->setHeader('Content-Disposition', "inline; filename*=UTF-8''" . rawurlencode($file['name']))
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Security-Policy', "default-src 'none'; sandbox")
            ->setBody((string) file_get_contents($file['path']));
    }
}
