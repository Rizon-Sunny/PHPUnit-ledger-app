<?php
declare(strict_types=1);

namespace App\Tests\Unit\Models;

use App\Account;
use App\CurrencyMismatchException;
use App\InsufficientFundsException;
use App\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AccountTest extends TestCase
{
    private Account $account;

    protected function setUp(): void
    {
        $this->account = new Account('acc-1', 'Alice', 'USD');
    }

    public function testNewAccountHasZeroBalance(): void
    {
        $this->assertSame(0, $this->account->balance()->amount);
        $this->assertSame('USD', $this->account->balance()->currency);
    }

    public function testDepositsAddUp(): void
    {
        $this->account->deposit(Money::of(1000, 'USD'));
        $this->account->deposit(Money::of(250, 'USD'));

        $this->assertSame(1250, $this->account->balance()->amount);
    }

    public function testWithdrawingTheExactBalanceLeavesZero(): void
    {
        $this->account->deposit(Money::of(1000, 'USD'));
        $this->account->withdraw(Money::of(1000, 'USD'));

        $this->assertSame(0, $this->account->balance()->amount);
    }

    public function testWithdrawingTooMuchChangesNothing(): void
    {
        $this->account->deposit(Money::of(1000, 'USD'));

        try {
            $this->account->withdraw(Money::of(1001, 'USD'));
            $this->fail('Expected InsufficientFundsException');
        } catch (InsufficientFundsException) {
        }

        $this->assertSame(1000, $this->account->balance()->amount);
    }

    public static function amountsThatAreNotPositive(): array
    {
        return [
            'deposit zero'      => ['deposit', 0],
            'deposit negative'  => ['deposit', -1],
            'withdraw zero'     => ['withdraw', 0],
            'withdraw negative' => ['withdraw', -1],
        ];
    }

    #[DataProvider('amountsThatAreNotPositive')]
    public function testAmountMustBePositive(string $operation, int $cents): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->account->$operation(Money::of($cents, 'USD'));
    }

    public function testDepositingAnotherCurrencyThrows(): void
    {
        $this->expectException(CurrencyMismatchException::class);

        $this->account->deposit(Money::of(100, 'EUR'));
    }

    public static function blankOwners(): array
    {
        return [
            'empty'       => [''],
            'only spaces' => ['   '],
        ];
    }

    #[DataProvider('blankOwners')]
    public function testBlankOwnerThrows(string $owner): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Account('acc-2', $owner, 'USD');
    }

    public function testOwnerIsTrimmedAndCurrencyUppercased(): void
    {
        $account = new Account('acc-2', '  Bob  ', 'usd');

        $this->assertSame('Bob', $account->owner());
        $this->assertSame('USD', $account->currency());
    }

    public function testStartingBalanceInAnotherCurrencyThrows(): void
    {
        $this->expectException(CurrencyMismatchException::class);

        new Account('acc-2', 'Bob', 'USD', Money::of(100, 'EUR'));
    }

    public function testNegativeStartingBalanceThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Account('acc-2', 'Bob', 'USD', Money::of(-1, 'USD'));
    }

    public function testEachDepositAndWithdrawalAddsAnEntry(): void
    {
        $this->account->deposit(Money::of(1000, 'USD'), 'salary');
        $this->account->withdraw(Money::of(300, 'USD'), 'rent');

        $entries = $this->account->newEntries();

        $this->assertCount(2, $entries);

        $this->assertSame('deposit', $entries[0]->kind);
        $this->assertSame(1000, $entries[0]->amount->amount);
        $this->assertSame(1000, $entries[0]->balanceAfter->amount);
        $this->assertSame('salary', $entries[0]->note);

        $this->assertSame('withdraw', $entries[1]->kind);
        $this->assertSame(300, $entries[1]->amount->amount);
        $this->assertSame(700, $entries[1]->balanceAfter->amount);
        $this->assertSame('rent', $entries[1]->note);
    }

    public function testRefusedWithdrawalAddsNoEntry(): void
    {
        try {
            $this->account->withdraw(Money::of(1, 'USD'));
            $this->fail('Expected InsufficientFundsException');
        } catch (InsufficientFundsException) {
        }

        $this->assertSame([], $this->account->newEntries());
    }

    public function testClearNewEntriesEmptiesTheList(): void
    {
        $this->account->deposit(Money::of(1000, 'USD'));
        $this->account->clearNewEntries();

        $this->assertSame([], $this->account->newEntries());
        $this->assertSame(1000, $this->account->balance()->amount);
    }

    public function testOwnerOf100BytesIsAccepted(): void
    {
        $owner = str_repeat('a', 100);

        $this->assertSame($owner, (new Account('acc-2', $owner, 'USD'))->owner());
    }

    public static function ownersThatAreTooLong(): array
    {
        return [
            '101 letters'                 => [str_repeat('a', 101)],
            '51 letters but 102 bytes'    => [str_repeat('é', 51)],
        ];
    }

    #[DataProvider('ownersThatAreTooLong')]
    public function testTooLongOwnerThrows(string $owner): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Account('acc-2', $owner, 'USD');
    }
}
