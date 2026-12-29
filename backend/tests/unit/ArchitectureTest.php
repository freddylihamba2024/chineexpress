<?php

namespace Tests\unit;

use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Garantit la règle du projet : seuls les modèles parlent à la base.
 *
 * @internal
 */
final class ArchitectureTest extends CIUnitTestCase
{
    private const FORBIDDEN = '/db_connect\s*\(|Database::connect|->db\b|->builder\s*\('
        . '|->(query|table|select|join|where\w*|orWhere\w*|like|groupBy|orderBy|having\w*|findAll|getResult\w*|getRow\w*)\s*\('
        . '|[\'"]\s*(SELECT\s.+\sFROM|INSERT\s+INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM)\s/i';

    public function testOnlyModelsAccessTheDatabase(): void
    {
        $violations = [];

        foreach (['Services', 'Controllers', 'DTO', 'Enums', 'Validation'] as $layer) {
            $files = [...glob(APPPATH . "Modules/*/{$layer}/*.php"), ...glob(APPPATH . "{$layer}/*.php")];

            foreach ($files as $file) {
                foreach (file($file) as $number => $line) {
                    if (preg_match(self::FORBIDDEN, $line) === 1) {
                        $violations[] = clean_path($file) . ':' . ($number + 1);
                    }
                }
            }
        }

        $this->assertSame([], $violations, 'Déplacez ces requêtes dans un modèle.');
    }

    #[DataProvider('provideDetection')]
    public function testRuleDetectsQueries(string $code, bool $forbidden): void
    {
        $this->assertSame($forbidden, preg_match(self::FORBIDDEN, $code) === 1);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function provideDetection(): iterable
    {
        yield 'connexion directe' => ['$db = db_connect();', true];

        yield 'query builder' => ['$this->orders->where("id", 1)->first();', true];

        yield 'SQL brut' => ['$sql = "SELECT id FROM orders WHERE id = 1";', true];

        yield 'méthode de modèle' => ['$this->orders->findForCustomer($id);', false];

        yield 'transaction' => ['$this->orders->atomic(fn () => $x);', false];
    }
}
