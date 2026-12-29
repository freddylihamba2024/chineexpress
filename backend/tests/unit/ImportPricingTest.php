<?php

namespace Tests\unit;

use App\Libraries\DailyRate;
use App\Libraries\RemoteImages;
use App\Modules\ProductImports\Services\PricingService;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 */
final class ImportPricingTest extends CIUnitTestCase
{
    #[DataProvider('providePrices')]
    public function testSellingPriceIsRoundedUp(string $cost, string $margin, string $step, string $expected): void
    {
        $this->assertSame($expected, PricingService::sellingPrice($cost, $margin, $step));
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function providePrices(): iterable
    {
        yield 'aux 5 centimes supérieurs' => ['3.80', '30', '0.05', '4.95'];

        yield 'déjà rond' => ['10', '30', '0.05', '13.00'];

        yield 'sans marge' => ['2.01', '0', '0.01', '2.01'];

        yield 'au dollar' => ['3.80', '30', '1.00', '5.00'];

        yield 'très petit prix' => ['0.001', '30', '0.05', '0.05'];
    }

    public function testCategoryMarginComesBeforeTheGeneralOne(): void
    {
        $byCategory = [['category_id' => 4, 'margin_percent' => '15']];

        $this->assertSame('15', PricingService::marginFor(4, '30', $byCategory));
        $this->assertSame('30', PricingService::marginFor(5, '30', $byCategory));
        $this->assertSame('30', PricingService::marginFor(null, '30', $byCategory));
    }

    public function testDailyRateRefusesUnusableAnswers(): void
    {
        $this->assertSame('6.69160500', DailyRate::read('{"base_code":"USD","rates":{"CNY":6.691605}}'));
        $this->assertSame('6.68310000', DailyRate::read('{"base":"USD","rates":{"CNY":6.6831}}'));

        foreach (['', '<html>', '{"base":"EUR","rates":{"CNY":7.8}}', '{"base":"USD","rates":{}}', '{"base":"USD","rates":{"CNY":0}}', '{"base":"USD","rates":{"CNY":669}}', '{"base":"USD","rates":{"CNY":"6.69"}}'] as $answer) {
            $this->assertNull(DailyRate::read($answer));
        }
    }

    public function testInternalAndUnsafeAddressesAreNeverContacted(): void
    {
        $this->assertSame([], RemoteImages::download([
            'http://example.com/a.png', 'https://127.0.0.1/a.png', 'https://localhost/a.png', 'https://169.254.169.254/latest', 'https://10.0.0.1/a.png',
            'https://u:p@example.com/a.png', 'https://example.com:8443/a.png', 'file:///etc/passwd', 'https://',
        ]));
    }
}
