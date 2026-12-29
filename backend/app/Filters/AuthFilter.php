<?php

namespace App\Filters;

use App\Exceptions\ApiException;
use App\Modules\Authentication\Services\SessionService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * « auth » exige une session valide ; « auth:users.view » exige aussi la permission,
 * « auth:@CUSTOMER » le rôle.
 */
final class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $header = $request->getHeaderLine('Authorization');
        $token  = preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) === 1 ? $matches[1] : '';

        $user = SessionService::create()->authenticate($token);
        service('authContext')->set($user);

        foreach ($arguments ?? [] as $permission) {
            if (str_starts_with($permission, '@')) {
                $user->hasRole(substr($permission, 1)) || throw ApiException::forbidden();
            } else {
                $user->authorize($permission);
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
