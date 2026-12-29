<?php

namespace Tests\unit;

use App\Exceptions\ApiException;
use App\Exceptions\ErrorPayload;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;

/**
 * @internal
 */
final class ErrorPayloadTest extends CIUnitTestCase
{
    public function testInternalDetailsAreHidden(): void
    {
        [$status, $payload] = ErrorPayload::from(new RuntimeException('password=secret'), 500);

        $this->assertSame(500, $status);
        $this->assertSame('internal_error', $payload['error']['code']);
        $this->assertStringNotContainsString('secret', json_encode($payload));
    }

    public function testValidationErrorsAreReturnedByField(): void
    {
        [$status, $payload] = ErrorPayload::from(ApiException::validation(['phone' => 'Requis.']), 500);

        $this->assertSame(422, $status);
        $this->assertSame('Requis.', $payload['error']['fields']->phone);
    }

    public function testUnknownStatusBecomesInternalError(): void
    {
        $this->assertSame(500, ErrorPayload::from(new RuntimeException('x'), 418)[0]);
    }
}
