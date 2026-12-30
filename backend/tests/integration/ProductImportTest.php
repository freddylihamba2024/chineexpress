<?php

namespace Tests\integration;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Modules\Administration\Services\ExchangeRateService;
use App\Modules\ProductImports\Services\ImportService;
use App\Modules\ProductImports\Services\PricingService;
use App\Modules\Products\Services\ProductService;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * De la page lue par l'extension au produit du catalogue.
 * Nécessite une base MySQL de test migrée ; ignoré sinon. Chaque test est annulé à la fin.
 *
 * @internal
 */
final class ProductImportTest extends CIUnitTestCase
{
    private const URL = 'https://www.alibaba.com/product-detail/zztest_990000000001.html';

    private const REVIEWED = [
        'name' => 'zztest Casque', 'category_id' => null, 'sku' => null, 'short_description' => 'Casque pliable', 'description' => null, 'brand' => null,
        'minimum_order_quantity' => null, 'weight_kg' => '0.350', 'publish' => null, 'images' => [], 'attributes' => [['name' => 'Bluetooth', 'value' => '5.3']],
        'variants' => [['name' => 'Noir'], ['name' => 'Blanc'], ['name' => 'Noir ']],
        'tiers'    => [['min_quantity' => 10, 'unit_price' => '4.95'], ['min_quantity' => 100, 'unit_price' => '4.20']],
    ];

    private CurrentUser $buyer;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('Database')->tests['DBDriver'] !== 'MySQLi') {
            $this->markTestSkipped('Aucune base MySQL de test configurée.');
        }

        db_connect()->transBegin();
        $id          = AccountService::create()->open([
            'first_name' => 'Test', 'last_name' => 'Achat', 'phone' => '+243890000901', 'email' => null, 'password' => 'motdepasse', 'account_type' => 'staff',
        ], [Role::ProcurementAgent]);
        $this->buyer = AccountService::create()->access($id, 'session') ?? $this->fail('Compte inactif.');
    }

    protected function tearDown(): void
    {
        if (config('Database')->tests['DBDriver'] === 'MySQLi') {
            db_connect()->transRollback();
        }

        parent::tearDown();
    }

    public function testReviewedImportBecomesDraftWithPricesAndHiddenSource(): void
    {
        $import = $this->capture();
        $this->assertSame('needs_review', $import['status']);
        $this->assertSame('0.350', $import['extracted']['weight_kg']);

        $product = ProductService::create()->details(ImportService::create()->confirm($import['id'], self::REVIEWED, $this->buyer), $this->buyer);

        $this->assertSame('draft', $product['status']);
        $this->assertSame(['Noir', 'Blanc'], array_column($product['variants'], 'name'));
        $this->assertSame(['4.95', 10, '0.350'], [$product['variants'][1]['indicative_price'], $product['variants'][1]['minimum_order_quantity'], $product['variants'][1]['weight_kg']]);
        $this->assertSame([['min_quantity' => 100, 'unit_price' => '4.20']], $product['variants'][1]['price_tiers']);
        $this->assertSame(['990000000001', '3.80', 'USD'], [$product['sources'][0]['external_product_id'], $product['sources'][0]['source_price'], $product['sources'][0]['source_currency']]);
        $this->assertSame('completed', ImportService::create()->details($import['id'])['status']);
    }

    public function testSameProductIsRefusedWhilePendingThenOnceImported(): void
    {
        $import = $this->capture();
        // Même numéro, autre adresse.
        $again = 'https://french.alibaba.com/product-detail/autre-titre_990000000001.html';

        $this->assertRefused(409, fn () => $this->capture($again));
        ImportService::create()->confirm($import['id'], self::REVIEWED, $this->buyer);
        $this->assertRefused(409, fn () => $this->capture($again));
        $this->assertRefused(409, fn () => ImportService::create()->confirm($import['id'], self::REVIEWED, $this->buyer));
    }

    public function testRejectedProductCanBeImportedAgain(): void
    {
        ImportService::create()->reject($this->capture()['id'], 'Trop cher');

        $this->assertSame('needs_review', $this->capture()['status']);
    }

    public function testRefusedConfirmationKeepsTheImportToReview(): void
    {
        $import = $this->capture();
        $rising = ['tiers' => [['min_quantity' => 10, 'unit_price' => '4.00'], ['min_quantity' => 100, 'unit_price' => '5.00']]] + self::REVIEWED;

        $error = $this->assertRefused(422, fn () => ImportService::create()->confirm($import['id'], $rising, $this->buyer));
        $this->assertArrayHasKey('tiers.1.unit_price', $error->fields);
        // Un agent d'achat n'a pas le droit de publier.
        $this->assertRefused(403, fn () => ImportService::create()->confirm($import['id'], ['publish' => true] + self::REVIEWED, $this->buyer));
        $this->assertRefused(422, fn () => ImportService::create()->confirm($import['id'], ['images' => [['url' => 'https://127.0.0.1/secret.png']]] + self::REVIEWED, $this->buyer));

        $this->assertSame('needs_review', ImportService::create()->details($import['id'])['status']);
    }

    public function testYuanPriceNeedsAnExchangeRate(): void
    {
        db_connect()->table('exchange_rates')->where('quote_currency', 'CNY')->delete();
        $tiers = [['min_quantity' => 2, 'price' => '25', 'currency' => 'CNY'], ['min_quantity' => 2, 'price' => '12.5', 'currency' => 'EUR']];
        $this->assertSame([null, null], array_column(PricingService::create()->suggest($tiers)['tiers'], 'unit_price'));

        ExchangeRateService::create()->record(['quote_currency' => 'CNY', 'rate' => '7.2', 'effective_at' => null, 'source' => null], $this->buyer->id);
        // 25 ÷ 7,2 = 3,4722 ; + 50 % = 5,2083 ; arrondi à 5,25.
        $this->assertSame(['5.25', null], array_column(PricingService::create()->suggest($tiers, '50')['tiers'], 'unit_price'));
    }

    public function testVariantsKeepTheirPhotoUntilItIsRemoved(): void
    {
        $service   = ProductService::create();
        $productId = ImportService::create()->confirm($this->capture()['id'], self::REVIEWED, $this->buyer);
        $images    = $service->attachImages($productId, ['noir' => '/media/products/zztest-1.png', 'blanc' => '/media/products/zztest-2.png'], null);
        [$black, $white] = array_column($service->details($productId, $this->buyer)['variants'], 'id');

        $service->setVariantImage($productId, [$black], $images['noir']);
        $service->setVariantImage($productId, [$white], $images['blanc']);
        $this->assertSame([$images['noir'], $images['blanc']], $this->variantImages($productId));

        $this->assertRefused(422, fn () => $service->setVariantImage($productId, [$black], $images['blanc'] + 1000));
        $this->assertRefused(422, fn () => $service->setVariantImage($productId, [$white + 1000], $images['blanc']));

        $service->removeImage($images['noir']);
        $service->setVariantImage($productId, [$white], null);
        $this->assertSame([null, null], $this->variantImages($productId));
    }

    /** Les photos sont copiées avant : ici, seul le lien avec les variantes est vérifié. */
    public function testImportLinksPhotosToVariants(): void
    {
        $service   = ImportService::create();
        $productId = ImportService::create()->confirm($this->capture()['id'], ['variants' => [['name' => 'Provisoire']]] + self::REVIEWED, $this->buyer);
        $images    = ProductService::create()->attachImages($productId, ['https://exemple.cn/rouge.jpg' => '/media/products/zztest-3.png'], null);

        $variants = [['name' => 'Rouge / M', 'image_url' => 'https://exemple.cn/rouge.jpg'], ['name' => 'Rouge / L', 'image_url' => 'https://exemple.cn/rouge.jpg'], ['name' => 'Vert / M', 'image_url' => 'https://exemple.cn/absente.jpg'], ['name' => 'Gris / M']];
        self::getPrivateMethodInvoker($service, 'addVariants')($productId, ['variants' => $variants] + self::REVIEWED, $images);

        $red = $images['https://exemple.cn/rouge.jpg'];
        $this->assertSame([null, $red, $red, null, null], $this->variantImages($productId));
    }

    /** @return list<int|null> */
    private function variantImages(int $productId): array
    {
        return array_column(ProductService::create()->details($productId, $this->buyer)['variants'], 'image_id');
    }

    /** @return array<string, mixed> */
    private function capture(string $url = self::URL): array
    {
        return ImportService::create()->capture([
            'source_url' => $url, 'title' => 'Foldable Headphone', 'minimum_order_quantity' => 10, 'weight' => '350 g', 'supplier' => 'Usine test',
            'images'     => [], 'options' => [['name' => 'Color', 'value' => 'Black', 'image_url' => null]], 'attributes' => [],
            'tiers'      => [['min_quantity' => 10, 'price' => '3.8', 'currency' => 'USD']],
        ], $this->buyer->id);
    }

    private function assertRefused(int $status, callable $action): ApiException
    {
        try {
            $action();
        } catch (ApiException $e) {
            $this->assertSame($status, $e->status);

            return $e;
        }

        $this->fail('Un refus était attendu.');
    }
}
