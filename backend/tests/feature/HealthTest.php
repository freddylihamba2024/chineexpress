<?php

namespace Tests\feature;

use App\Modules\Administration\Models\DatabaseSchemaModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 */
final class HealthTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    #[DataProvider('provideStates')]
    public function testHealthReflectsDatabaseState(bool $reachable, int $status, string $label): void
    {
        $model = $this->createStub(DatabaseSchemaModel::class);
        $model->method('isReachable')->willReturn($reachable);
        Factories::injectMock('models', DatabaseSchemaModel::class, $model);

        $response = $this->get('api/v1/health');

        $response->assertStatus($status);
        $response->assertJSONFragment(['data' => ['status' => $label]]);
        $this->assertTrue($response->response()->hasHeader('X-Request-Id'));
    }

    /** @return iterable<string, array{bool, int, string}> */
    public static function provideStates(): iterable
    {
        yield 'base disponible' => [true, 200, 'ok'];

        yield 'base indisponible' => [false, 503, 'degraded'];
    }
}
