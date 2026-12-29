<?php

namespace Tests\integration;

use App\Modules\Administration\Models\DatabaseSchemaModel;
use App\Modules\Administration\Services\SchemaCheckService;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;

/**
 * Nécessite une base MySQL de test (database.tests.*) ; ignoré sinon.
 *
 * @internal
 */
final class DatabaseSchemaTest extends CIUnitTestCase
{
    private DatabaseSchemaModel $model;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('Database')->tests['DBDriver'] !== 'MySQLi') {
            $this->markTestSkipped('Aucune base MySQL de test configurée.');
        }

        $this->model = new DatabaseSchemaModel();
    }

    public function testDatabaseMatchesReference(): void
    {
        $this->assertTrue($this->model->isReachable());

        $report = (new SchemaCheckService($this->model))->compare(SchemaCheckService::referenceSql());

        $this->assertSame([], $report['missing_tables']);
        $this->assertSame([], $report['missing_columns']);
        $this->assertSame([], $report['extra_tables']);
        $this->assertSame([], $report['extra_columns']);
    }

    public function testAtomicRollsBackOnFailure(): void
    {
        $db    = db_connect();
        $count = $db->table('currencies')->countAllResults();

        try {
            $this->model->atomic(static function () use ($db): void {
                $db->table('currencies')->insert(['code' => 'TST', 'name' => 'Test']);

                throw new RuntimeException('échec simulé');
            });
            $this->fail('Une exception était attendue.');
        } catch (RuntimeException $e) {
            $this->assertSame('échec simulé', $e->getMessage());
        }

        $this->assertSame($count, $db->table('currencies')->countAllResults());
    }
}
