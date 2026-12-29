<?php

namespace Tests\unit;

use App\Libraries\PhoneNumber;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @internal
 */
final class PhoneNumberTest extends CIUnitTestCase
{
    #[DataProvider('provideNumbers')]
    public function testNormalize(string $input, ?string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($input));
    }

    /** @return iterable<string, array{string, string|null}> */
    public static function provideNumbers(): iterable
    {
        yield 'local' => ['081 234 5678', '+243812345678'];

        yield 'international' => ['+243 81-234-5678', '+243812345678'];

        yield 'préfixe 00' => ['00243812345678', '+243812345678'];

        yield 'sans plus' => ['243812345678', '+243812345678'];

        yield 'Chine' => ['+86 138 0000 0000', '+8613800000000'];

        yield 'zéro en trop' => ['+2430812345678', null];

        yield 'trop court' => ['0812', null];

        yield 'texte' => ['abc', null];
    }
}
