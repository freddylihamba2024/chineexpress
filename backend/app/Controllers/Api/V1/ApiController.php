<?php

namespace App\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\ResponseInterface;
use OpenApi\Attributes as OA;

/**
 * Base des contrôleurs : lire la requête, appeler un service, répondre.
 */
#[OA\Info(version: '1.0.0', title: 'API Chine Express RDC', description: 'Sourcing et approvisionnement Chine → RDC.')]
#[OA\Server(url: '/api/v1')]
#[OA\SecurityScheme(securityScheme: 'bearerAuth', type: 'http', scheme: 'bearer', bearerFormat: 'JWT')]
#[OA\Schema(
    schema: 'Error',
    properties: [
        new OA\Property(property: 'error', properties: [
            new OA\Property(property: 'code', type: 'string', example: 'validation_failed'),
            new OA\Property(property: 'message', type: 'string'),
            new OA\Property(property: 'fields', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'string')),
            new OA\Property(property: 'request_id', type: 'string'),
        ], type: 'object'),
    ],
    type: 'object',
)]
abstract class ApiController extends Controller
{
    private const MAX_LIST = 100;

    /** @var IncomingRequest */
    protected $request;

    /** @param array<string, mixed> $meta */
    protected function respond(mixed $data, int $status = 200, array $meta = []): ResponseInterface
    {
        $body = ['data' => $data];

        if ($meta !== []) {
            $body['meta'] = $meta;
        }

        return $this->response->setStatusCode($status)->setJSON($body);
    }

    /** @param array{rows: list<array<string, mixed>>, total: int} $result */
    protected function respondPage(array $result): ResponseInterface
    {
        return $this->respond($result['rows'], meta: $this->pagination() + ['total' => $result['total']]);
    }

    protected function noContent(): ResponseInterface
    {
        return $this->response->setStatusCode(204);
    }

    /**
     * Valide le corps JSON (ou multipart) et ne renvoie que les champs déclarés dans les règles.
     *
     * @param array<string, mixed>                $rules
     * @param array<string, array<string, mixed>> $lists Règles des éléments de chaque liste ; « nom? » : liste facultative
     *
     * @return array<string, mixed>
     */
    protected function validated(array $rules, array $lists = []): array
    {
        try {
            $input = $this->request->is('json') ? $this->request->getJSON(true) : $this->request->getPost();
        } catch (HTTPException) {
            throw new ApiException(400, 'bad_request', 'Le corps de la requête doit être un JSON valide.');
        }

        $input          = is_array($input) ? $input : [];
        [$data, $errors] = $rules === [] ? [[], []] : self::check($rules, $input);

        foreach ($lists as $name => $itemRules) {
            $optional    = str_ends_with($name, '?');
            $name        = rtrim($name, '?');
            $items       = $input[$name] ?? [];
            $data[$name] = [];

            if (! is_array($items) || ! array_is_list($items) || count($items) > self::MAX_LIST || ($items === [] && ! $optional)) {
                $errors[$name] = 'Une liste de 1 à ' . self::MAX_LIST . ' éléments est attendue.';

                continue;
            }

            foreach ($items as $index => $item) {
                [$data[$name][], $itemErrors] = self::check($itemRules, is_array($item) ? $item : []);

                foreach ($itemErrors as $field => $message) {
                    $errors["{$name}.{$index}.{$field}"] = $message;
                }
            }
        }

        if ($errors !== []) {
            throw ApiException::validation($errors);
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $rules
     * @param array<string, mixed> $input
     *
     * @return array{array<string, mixed>, array<string, string>} Données déclarées, erreurs
     */
    private static function check(array $rules, array $input): array
    {
        $validation = service('validation')->reset()->setRules($rules);

        if (! $validation->run($input)) {
            return [[], $validation->getErrors()];
        }

        // Un champ absent ou vide vaut null : les services n'ont qu'un cas à traiter.
        $data = $validation->getValidated() + array_fill_keys(array_keys($rules), null);

        return [array_map(static fn ($value) => $value === '' ? null : $value, $data), []];
    }

    protected function uploadedFile(string $name = 'file'): UploadedFile
    {
        return $this->optionalFile($name) ?? throw ApiException::validation([$name => 'Joignez un fichier.']);
    }

    protected function optionalFile(string $name): ?UploadedFile
    {
        $file = $this->request->getFile($name);

        return $file === null || $file->getError() === UPLOAD_ERR_NO_FILE ? null : $file;
    }

    protected function user(): CurrentUser
    {
        return service('authContext')->user();
    }

    /** @return array{page: int, per_page: int} */
    protected function pagination(): array
    {
        return [
            'page'     => max(1, (int) $this->request->getGet('page')),
            'per_page' => min(100, max(1, (int) ($this->request->getGet('per_page') ?? 20))),
        ];
    }

    /** Paramètre d'URL texte ; un tableau (?q[]=) est ignoré. */
    protected function queryString(string $name): ?string
    {
        $value = $this->request->getGet($name);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * Filtre limité aux valeurs connues.
     *
     * @param class-string<\BackedEnum> $enum
     */
    protected function queryEnum(string $name, string $enum): ?string
    {
        $value = $this->queryString($name);

        if ($value !== null && $enum::tryFrom($value) === null) {
            throw ApiException::validation([$name => 'Valeur inconnue.']);
        }

        return $value;
    }

    protected function queryId(string $name): ?int
    {
        $value = (int) $this->queryString($name);

        return $value > 0 ? $value : null;
    }
}
