<?php

namespace App\Exceptions;

use CodeIgniter\Exceptions\HTTPExceptionInterface;
use RuntimeException;
use Throwable;

/**
 * Erreur métier destinée au client : son message peut être affiché tel quel.
 */
class ApiException extends RuntimeException implements HTTPExceptionInterface
{
    /**
     * @param array<string, string> $fields Erreurs par champ de formulaire
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $fields = [],
        ?Throwable $previous = null,
    ) {
        // Le statut sert de code : Config\Exceptions n'enregistre pas les refus ordinaires.
        parent::__construct($message, $status, $previous);
    }

    public static function unauthorized(string $message = 'Authentification requise.'): self
    {
        return new self(401, 'unauthorized', $message);
    }

    public static function forbidden(string $message = "Vous n'avez pas accès à cette ressource."): self
    {
        return new self(403, 'forbidden', $message);
    }

    public static function notFound(string $message = 'Ressource introuvable.'): self
    {
        return new self(404, 'not_found', $message);
    }

    /** Transition de statut impossible, doublon, etc. */
    public static function conflict(string $message): self
    {
        return new self(409, 'conflict', $message);
    }

    public static function tooManyRequests(): self
    {
        return new self(429, 'too_many_requests', 'Trop de tentatives. Réessayez dans quelques minutes.');
    }

    /** @param array<string, string> $fields */
    public static function validation(array $fields): self
    {
        return new self(422, 'validation_failed', 'Certaines informations sont invalides.', $fields);
    }
}
