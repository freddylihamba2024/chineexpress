<?php

namespace Tests\unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Détecte les signatures incompatibles avec CodeIgniter dès les tests, sans base de données.
 *
 * @internal
 */
final class ClassLoadingTest extends CIUnitTestCase
{
    public function testEveryModuleClassLoads(): void
    {
        $files = glob(APPPATH . 'Modules/*/{Controllers,DTO,Enums,Models,Services,Validation}/*.php', GLOB_BRACE) ?: [];
        $this->assertNotSame([], $files);

        foreach ($files as $file) {
            $class = 'App\\' . str_replace(['/', '.php'], ['\\', ''], substr($file, strlen(APPPATH)));
            $this->assertTrue(class_exists($class) || enum_exists($class), $class);
        }
    }
}
