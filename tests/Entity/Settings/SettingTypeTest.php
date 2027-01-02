<?php

namespace App\Tests\Entity\Settings;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use App\Entity\Settings\SettingType;
use PHPUnit\Framework\Attributes\DataProvider;

final class SettingTypeTest extends TestCase
{
    #[DataProvider('validDecimals')]
    public function testNormalizesDecimal(mixed $input, string $expected): void
    {
        self::assertSame($expected, SettingType::Decimal->normalize($input, ['min' => 0, 'max' => 1000]));
    }

    /** @return iterable<array{mixed, string}> */
    public static function validDecimals(): iterable
    {
        yield ['32,5', '32.5'];
        yield [' 32.5 ', '32.5'];
        yield [30, '30'];
        yield ['0', '0'];
        yield ['', ''];
    }

    #[DataProvider('invalidDecimals')]
    public function testRejectsInvalidDecimal(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);

        SettingType::Decimal->normalize($input, ['min' => 0, 'max' => 1000]);
    }

    /** @return iterable<array{string}> */
    public static function invalidDecimals(): iterable
    {
        yield ['abc'];
        yield ['-1'];
        yield ['1000,1'];
        yield ['1.000,5'];
        yield ['1e3'];
        yield ['32,5 ct'];
    }
}
