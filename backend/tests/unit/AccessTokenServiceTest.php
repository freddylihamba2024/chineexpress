<?php

namespace Tests\unit;

use App\Modules\Authentication\Services\AccessTokenService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Auth;
use RuntimeException;

/**
 * @internal
 */
final class AccessTokenServiceTest extends CIUnitTestCase
{
    private function service(string $secret, int $ttl = 900): AccessTokenService
    {
        $config            = new Auth();
        $config->jwtSecret = $secret;
        $config->accessTtl = $ttl;

        return new AccessTokenService($config);
    }

    public function testIssuedTokenIsAccepted(): void
    {
        $service = $this->service(str_repeat('a', 32));

        $this->assertSame(['user_id' => 7, 'session_id' => 'abc'], $service->verify($service->issue(7, 'abc')));
    }

    public function testExpiredOrForeignTokenIsRejected(): void
    {
        $service = $this->service(str_repeat('a', 32));

        $this->assertNull($service->verify($this->service(str_repeat('a', 32), -1)->issue(7, 'abc')));
        $this->assertNull($service->verify($this->service(str_repeat('b', 32))->issue(7, 'abc')));
        $this->assertNull($service->verify('nimporte.quoi'));
    }

    public function testShortSecretIsRefused(): void
    {
        $this->expectException(RuntimeException::class);
        $this->service('trop-court');
    }
}
