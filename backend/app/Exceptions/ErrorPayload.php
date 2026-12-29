<?php

namespace App\Exceptions;

use App\Libraries\RequestId;
use Throwable;

/**
 * Traduit une exception en réponse d'erreur, sans divulguer de détail interne.
 */
final class ErrorPayload
{
    private const HTTP_ERRORS = [
        400 => ['bad_request', 'Requête invalide.'],
        401 => ['unauthorized', 'Authentification requise.'],
        403 => ['forbidden', "Vous n'avez pas accès à cette ressource."],
        404 => ['not_found', 'Ressource introuvable.'],
        405 => ['method_not_allowed', 'Méthode non autorisée.'],
        429 => ['too_many_requests', 'Trop de requêtes. Réessayez dans un instant.'],
    ];

    /**
     * @return array{int, array{error: array<string, mixed>}}
     */
    public static function from(Throwable $exception, int $statusCode, bool $debug = false): array
    {
        if ($exception instanceof ApiException) {
            $status  = $exception->status;
            $code    = $exception->errorCode;
            $message = $exception->getMessage();
            $fields  = $exception->fields;
        } else {
            $status           = isset(self::HTTP_ERRORS[$statusCode]) ? $statusCode : 500;
            [$code, $message] = self::HTTP_ERRORS[$status] ?? ['internal_error', 'Une erreur interne est survenue.'];
            $fields           = [];
        }

        $error = [
            'code'       => $code,
            'message'    => $message,
            'fields'     => (object) $fields,
            'request_id' => RequestId::current(),
        ];

        if ($debug && $status === 500) {
            $error['debug'] = [
                'exception' => $exception::class,
                'message'   => $exception->getMessage(),
                'location'  => clean_path($exception->getFile()) . ':' . $exception->getLine(),
            ];
        }

        return [$status, ['error' => $error]];
    }
}
