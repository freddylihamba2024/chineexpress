<?php

namespace Tests\integration;

use App\Modules\Products\Services\CatalogService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Storefront;

/**
 * Pages vues par le grand public.
 * Nécessite une base MySQL de test migrée ; ignoré sinon. Chaque test est annulé à la fin.
 *
 * @internal
 */
final class StorefrontTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const NO_FILTER = ['search' => 'zztest', 'category' => null, 'price_min' => null, 'price_max' => null, 'moq_max' => null, 'wholesale' => false, 'sort' => 'newest'];

    protected function setUp(): void
    {
        parent::setUp();

        if (config('Database')->tests['DBDriver'] !== 'MySQLi') {
            $this->markTestSkipped('Aucune base MySQL de test configurée.');
        }

        db_connect()->transBegin();
        $lamp = $this->product('zztest-lampe', 'zztest Lampe <LED> $1', 'published', '10.00', 5);
        $this->product('zztest-sac', 'zztest Sac', 'published', '20.00', 2);
        $this->product('zztest-brouillon', 'zztest Brouillon', 'draft', '1.00', 1);
        db_connect()->table('product_price_tiers')->insertBatch([
            ['variant_id' => $lamp, 'min_quantity' => 50, 'unit_price' => '8.00'],
            ['variant_id' => $lamp, 'min_quantity' => 100, 'unit_price' => '7.50'],
        ]);
    }

    protected function tearDown(): void
    {
        if (config('Database')->tests['DBDriver'] === 'MySQLi') {
            db_connect()->transRollback();
        }

        parent::tearDown();
    }

    public function testCardShowsBestWholesalePrice(): void
    {
        $cards = array_column(CatalogService::create()->page(self::NO_FILTER, 1, 20)['rows'], 'wholesale_price', 'slug');

        $this->assertEqualsCanonicalizing(['zztest-lampe' => '7.50', 'zztest-sac' => null], $cards);
    }

    public function testFiltersAndSortByMinimumQuantity(): void
    {
        $this->assertSame(['zztest-sac', 'zztest-lampe'], $this->slugs(['sort' => 'moq_asc']));
        $this->assertSame(['zztest-sac'], $this->slugs(['moq_max' => 4]));
        $this->assertSame(['zztest-lampe'], $this->slugs(['wholesale' => true]));
    }

    public function testSitemapListsOnlyPublishedProducts(): void
    {
        config(Storefront::class)->publicUrl = 'https://exemple.cd/';
        $response = $this->get('sitemap.xml');

        $response->assertStatus(200);
        $body = (string) $response->response()->getBody();
        $this->assertNotFalse(simplexml_load_string($body));
        $this->assertStringContainsString('<loc>https://exemple.cd/produits/zztest-lampe</loc>', $body);
        $this->assertStringNotContainsString('zztest-brouillon', $body);
    }

    public function testProductPageCarriesEscapedPreview(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'index');
        file_put_contents($file, '<head><!-- meta:start --><title>Accueil</title><!-- meta:end --></head><div id="root"></div>');
        config(Storefront::class)->indexFile = $file;

        // Les deux appels partagent le même objet réponse : vérifier le premier avant de lancer le second.
        $found = $this->get('produits/zztest-lampe');
        $found->assertStatus(200);
        $body = (string) $found->response()->getBody();
        $this->assertStringContainsString('<title>zztest Lampe &lt;LED&gt; $1 | Chine Express RDC</title>', $body);
        $this->assertStringContainsString('<div id="root"></div>', $body);
        $this->assertStringNotContainsString('Accueil', $body);

        $missing = $this->get('produits/zztest-brouillon');
        unlink($file);
        $missing->assertStatus(404);
        $this->assertStringContainsString('noindex', (string) $missing->response()->getBody());
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return list<string>
     */
    private function slugs(array $filters): array
    {
        return array_column(CatalogService::create()->page($filters + self::NO_FILTER, 1, 20)['rows'], 'slug');
    }

    /** @return int Identifiant de la variante */
    private function product(string $slug, string $name, string $status, string $price, int $minimum): int
    {
        $db = db_connect();
        $db->table('products')->insert(['name' => $name, 'slug' => $slug, 'publication_status' => $status, 'published_at' => '2026-01-01 00:00:00']);
        $db->table('product_variants')->insert([
            'product_id' => $db->insertID(), 'variant_name' => 'Standard', 'indicative_price' => $price, 'currency_code' => 'USD', 'minimum_order_quantity' => $minimum,
        ]);

        return (int) $db->insertID();
    }
}
