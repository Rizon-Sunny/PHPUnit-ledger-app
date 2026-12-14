<?php
declare(strict_types=1);

namespace App\Tests\Unit\Services;

use App\Account;
use App\AccountRepository;
use App\LedgerService;
use App\Tests\Support\InMemoryAccountRepository;
use PHPUnit\Framework\TestCase;

final class LedgerServiceTest extends TestCase
{
    // positive test with a mock: a good deposit is saved once, with the new balance
    public function testDepositSavesTheUpdatedAccountOnce(): void
    {
        $account = new Account('a', 'Alice', 'USD');
        $repo = $this->createMock(AccountRepository::class);
        $repo->method('find')->willReturn($account);

        $repo->expects($this->once())
            ->method('save')
            ->with($this->callback(
                // checked at the moment save is called
                fn (Account $saved) => $saved === $account && $saved->balance()->amount === 1000
            ));

        (new LedgerService($repo))->deposit('a', '10');
    }

    // T7.4 fake: check what was really saved, not which methods were called
    public function testDepositAddsTheMoneyToTheStoredAccount(): void
    {
        // arrange
        $repo = new InMemoryAccountRepository();
        $repo->save(new Account('a', 'Alice', 'USD'));

        // act
        (new LedgerService($repo))->deposit('a', '10');

        // assert: load it again, to see what was stored
        $this->assertSame(1000, $repo->find('a')->balance()->amount);
    }

    // T7.2 stub: it only gives fixed answers
    public function testDepositDoesNotHideAFailedSave(): void
    {
        $repo = $this->createStub(AccountRepository::class);
        $repo->method('find')->willReturn(new Account('a', 'Alice', 'USD'));
        $repo->method('save')->willThrowException(new \PDOException('down'));

        $this->expectException(\PDOException::class);

        (new LedgerService($repo))->deposit('a', '10');
    }

    // T7.3 mock: it checks whether save was called
    public function testABadAmountIsNeverSaved(): void
    {
        $repo = $this->createMock(AccountRepository::class);
        $repo->method('find')->willReturn(new Account('a', 'Alice', 'USD'));
        $repo->expects($this->never())->method('save');

        $this->expectException(\InvalidArgumentException::class);

        (new LedgerService($repo))->deposit('a', 'abc');
    }
}
