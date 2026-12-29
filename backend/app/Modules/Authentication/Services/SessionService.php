<?php

namespace App\Modules\Authentication\Services;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Authentication\DTO\IssuedSession;
use App\Modules\Authentication\Models\RefreshTokenModel;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\HTTP\IncomingRequest;
use Config\Auth;

/**
 * Sessions : jeton d'accès court et refresh token à usage unique.
 * Réutiliser un ancien refresh token ferme la session (jeton probablement volé).
 */
final class SessionService
{
    /** Tolérance pour deux onglets ou une réponse perdue sur un réseau instable. */
    private const REUSE_GRACE_SECONDS = 20;

    public function __construct(
        private readonly RefreshTokenModel $tokens,
        private readonly AccessTokenService $accessTokens,
        private readonly AccountService $accounts,
        private readonly AuditService $audit,
        private readonly Auth $config,
    ) {
    }

    public static function create(): self
    {
        $config = config(Auth::class);

        return new self(model(RefreshTokenModel::class), new AccessTokenService($config), AccountService::create(), AuditService::create(), $config);
    }

    public function open(int $userId): IssuedSession
    {
        return $this->issue($userId, bin2hex(random_bytes(18)));
    }

    public function refresh(string $refreshToken): IssuedSession
    {
        $session = $this->tokens->atomic(function () use ($refreshToken): ?IssuedSession {
            $current = $refreshToken === '' ? null : $this->tokens->findByHashForUpdate(self::fingerprint($refreshToken));

            if ($current === null || (bool) $current['is_expired']) {
                return null;
            }

            $userId   = (int) $current['user_id'];
            $familyId = $current['family_id'];

            if ($current['revoked_seconds_ago'] !== null) {
                if (! $this->tokens->isSessionActive($userId, $familyId)) {
                    return null;
                }

                if ((int) $current['revoked_seconds_ago'] > self::REUSE_GRACE_SECONDS) {
                    $this->tokens->revokeFamily($familyId);
                    $this->audit->record('auth.refresh_token_reused', 'user', $userId, actorId: $userId);

                    return null;
                }
            }

            if ($this->accounts->access($userId, $familyId) === null) {
                $this->tokens->revokeFamily($familyId);

                return null;
            }

            $this->tokens->revoke((int) $current['id']);

            return $this->issue($userId, $familyId);
        });

        // Levée hors de la transaction : la fermeture d'une session suspecte doit être conservée.
        return $session ?? throw ApiException::unauthorized('Votre session a expiré. Reconnectez-vous.');
    }

    public function authenticate(string $accessToken): CurrentUser
    {
        $claims = $accessToken === '' ? null : $this->accessTokens->verify($accessToken);

        if ($claims === null || ! $this->tokens->isSessionActive($claims['user_id'], $claims['session_id'])) {
            throw ApiException::unauthorized();
        }

        return $this->accounts->access($claims['user_id'], $claims['session_id']) ?? throw ApiException::unauthorized();
    }

    public function close(string $refreshToken): void
    {
        $this->tokens->atomic(function () use ($refreshToken): void {
            $current = $this->tokens->findByHashForUpdate(self::fingerprint($refreshToken));

            if ($current !== null) {
                $this->tokens->revokeFamily($current['family_id']);
            }
        });
    }

    public function closeAll(int $userId, ?string $exceptSessionId = null): void
    {
        $this->tokens->revokeAllForUser($userId, $exceptSessionId);
    }

    private function issue(int $userId, string $sessionId): IssuedSession
    {
        $request = service('request');
        $isHttp  = $request instanceof IncomingRequest;
        $refresh = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        $this->tokens->store(
            $userId,
            self::fingerprint($refresh),
            $sessionId,
            $this->config->refreshTtl,
            $isHttp ? $request->getIPAddress() : null,
            $isHttp ? $request->getUserAgent()->getAgentString() : null,
        );

        return new IssuedSession($userId, $this->accessTokens->issue($userId, $sessionId), $this->config->accessTtl, $refresh);
    }

    private static function fingerprint(string $token): string
    {
        return hash('sha256', $token);
    }
}
