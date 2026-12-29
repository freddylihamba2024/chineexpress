<?php

namespace Tests\unit;

use App\Modules\Administration\Services\SchemaCheckService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class SchemaReferenceTest extends CIUnitTestCase
{
    public function testReferenceSchemaIsFullyParsed(): void
    {
        $tables = SchemaCheckService::parse(SchemaCheckService::referenceSql());

        $this->assertCount(58, $tables);
        $this->assertSame(['code', 'name', 'symbol', 'decimal_places', 'is_active'], $tables['currencies']);
        $this->assertContains('quote_id', $tables['orders']);
        $this->assertContains('purpose', $tables['payments']);
    }
}
