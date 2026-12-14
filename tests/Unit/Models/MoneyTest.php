<?php
declare(strict_types=1);

namespace App\Tests\Unit\Models;

use App\CurrencyMismatchException;
use App\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testOfStoresCentsAndUppercasesTheCurrency(): void
    {
        $money = Money::of(1234, 'usd');

        $this->assertSame(1234, $money->amount);
        $this->assertSame('USD', $money->currency);
    }

    public function testAddingDifferentCurrenciesThrows(): void
    {
        $this->expectException(CurrencyMismatchException::class);

        Money::of(100, 'USD')->add(Money::of(100, 'EUR'));
    }

    public function testAddReturnsTheSumAndLeavesTheOriginalUnchanged(): void
    {
        $original = Money::of(100, 'USD');

        $sum = $original->add(Money::of(50, 'USD'));

        $this->assertSame(150, $sum->amount);
        $this->assertSame('USD', $sum->currency);
        $this->assertSame(100, $original->amount);
    }

    public static function formatCases(): array
    {
        return [
            'whole and cents' => [1234, 'USD 12.34'],
            'cents only'      => [5, 'USD 0.05'],
            'negative cents'  => [-5, 'USD -0.05'],
            'zero'            => [0, 'USD 0.00'],
            'whole only'      => [100, 'USD 1.00'],
        ];
    }

    #[DataProvider('formatCases')]
    public function testFormat(int $cents, string $expected): void
    {
        $this->assertSame($expected, Money::of($cents, 'USD')->format());
    }

    public static function parseCases(): array
    {
        return [
            'two decimals'       => ['12.34', 1234],
            'no decimals'        => ['12', 1200],
            'one decimal'        => ['12.5', 1250],
            'cents only'         => ['0.05', 5],
            'surrounding spaces' => [' 7.00 ', 700],
            'negative cents'     => ['-0.05', -5],
            'largest allowed'    => ['999999999999.99', 99999999999999],
        ];
    }

    #[DataProvider('parseCases')]
    public function testParse(string $text, int $expectedCents): void
    {
        $this->assertSame($expectedCents, Money::parse($text, 'USD')->amount);
    }

    public static function invalidAmounts(): array
    {
        return [
            'empty'                => [''],
            'letters'              => ['abc'],
            'three decimals'       => ['12.345'],
            'thousands separator'  => ['1,000'],
            'scientific notation'  => ['1e3'],
            'no whole part'        => ['.5'],
            'trailing dot'         => ['12.'],
            'one over the limit'   => ['1000000000000'],
            'overflows an integer' => ['99999999999999999999'],
        ];
    }

    #[DataProvider('invalidAmounts')]
    public function testParseRejects(string $text): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Money::parse($text, 'USD');
    }
}
