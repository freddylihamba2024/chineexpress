<?php

namespace App\Exceptions;

use App\Libraries\RequestId;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\HTTP\Cors;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Point de sortie unique des erreurs HTTP : toujours du JSON.
 */
final class ApiExceptionHandler implements ExceptionHandlerInterface
{
    public function handle(
        Throwable $exception,
        RequestInterface $request,
        ResponseInterface $response,
        int $statusCode,
        int $exitCode,
    ): void {
        [$status, $payload] = ErrorPayload::from($exception, $statusCode, ENVIRONMENT === 'development');

        if ($status >= 500) {
            // Relie la trace déjà journalisée par CodeIgniter à la réponse reçue par le client.
            log_message('error', 'request_id={id} status={status}', ['id' => RequestId::current(), 'status' => $status]);
        }

        // Une route inconnue échoue avant les filtres : les en-têtes CORS sont donc ajoutés ici.
        $cors = Cors::factory();
        if (! $cors->hasResponseHeaders($request, $response)) {
            $cors->addResponseHeaders($request, $response);
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $response
            ->setStatusCode($status)
            ->setHeader('X-Request-Id', RequestId::current())
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON($payload)
            ->send();

        if (ENVIRONMENT !== 'testing') {
            exit($exitCode);
        }
    }
}
