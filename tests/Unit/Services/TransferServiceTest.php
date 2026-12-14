<?php
declare(strict_types=1);

namespace App\Tests\Unit\Services;

use App\Account;
use App\CurrencyMismatchException;
use App\InsufficientFundsException;
use App\Money;
use App\Tests\Support\AccountBuilder;
use App\TransferService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TransferServiceTest extends TestCase
{
    private Account $alice;
    private Account $bob;
    private TransferService $transfers;

    protected function setUp(): void
    {
        $this->alice = AccountBuilder::anAccount()->withId('a')->ownedBy('Alice')->withBalance(10000)->build();
        $this->bob = AccountBuilder::anAccount()->withId('b')->ownedBy('Bob')->build();
        $this->transfers = new TransferService();
    }

    public function testMovesMoneyBetweenAccounts(): void
    {
        $this->transfers->transfer($this->alice, $this->bob, Money::of(4000, 'USD'));

        $this->assertSame(6000, $this->alice->balance()->amount);
        $this->assertSame(4000, $this->bob->balance()->amount);
    }

    public function testTotalStaysTheSame(): void
    {
        $before = $this->alice->balance()->add($this->bob->balance());

        $this->transfers->transfer($this->alice, $this->bob, Money::of(4000, 'USD'));

        $this->assertEquals($before, $this->alice->balance()->add($this->bob->balance()));
    }

    public function testTransferringTheExactBalanceLeavesZero(): void
    {
        $this->transfers->transfer($this->alice, $this->bob, Money::of(10000, 'USD'));

        $this->assertSame(0, $this->alice->balance()->amount);
        $this->assertSame(10000, $this->bob->balance()->amount);
    }

    public static function refusedAmounts(): array
    {
        return [
            'too much'         => [10001, 'USD', InsufficientFundsException::class],
            'zero'             => [0, 'USD', \InvalidArgumentException::class],
            'negative'         => [-1, 'USD', \InvalidArgumentException::class],
            'another currency' => [100, 'EUR', CurrencyMismatchException::class],
        ];
    }

    #[DataProvider('refusedAmounts')]
    public function testRefusedTransferChangesNothing(int $cents, string $currency, string $expected): void
    {
        try {
            $this->transfers->transfer($this->alice, $this->bob, Money::of($cents, $currency));
            $this->fail('Expected ' . $expected);
        } catch (\InvalidArgumentException | \DomainException $e) {
            $this->assertInstanceOf($expected, $e);
        }

        $this->assertSame(10000, $this->alice->balance()->amount);
        $this->assertSame(0, $this->bob->balance()->amount);
        $this->assertSame([], $this->alice->newEntries());
        $this->assertSame([], $this->bob->newEntries());
    }

    public function testRefusesAReceiverInAnotherCurrency(): void
    {
        $eve = AccountBuilder::anAccount()->withId('e')->ownedBy('Eve')->inCurrency('EUR')->build();

        try {
            $this->transfers->transfer($this->alice, $eve, Money::of(100, 'USD'));
            $this->fail('Expected CurrencyMismatchException');
        } catch (CurrencyMismatchException) {
        }

        $this->assertSame(10000, $this->alice->balance()->amount);
        $this->assertSame(0, $eve->balance()->amount);
        $this->assertSame([], $this->alice->newEntries());
    }

    public function testRefusesTheSameAccountLoadedTwice(): void
    {
        // two objects with one id, like two rows loaded from the database
        $copy = AccountBuilder::anAccount()->withId('a')->ownedBy('Alice')->withBalance(10000)->build();

        try {
            $this->transfers->transfer($this->alice, $copy, Money::of(100, 'USD'));
            $this->fail('Expected InvalidArgumentException');
        } catch (\InvalidArgumentException) {
        }

        $this->assertSame(10000, $this->alice->balance()->amount);
        $this->assertSame(10000, $copy->balance()->amount);
    }

    public function testEachSideRecordsANoteNamingTheOther(): void
    {
        $this->transfers->transfer($this->alice, $this->bob, Money::of(4000, 'USD'));

        $this->assertSame('Transfer to Bob', $this->alice->newEntries()[0]->note);
        $this->assertSame('Transfer from Alice', $this->bob->newEntries()[0]->note);
    }
}
