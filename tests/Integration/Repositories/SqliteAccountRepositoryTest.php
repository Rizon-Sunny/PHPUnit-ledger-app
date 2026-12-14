<?php
declare(strict_types=1);

namespace App\Tests\Integration\Repositories;

use App\Account;
use App\AccountNotFoundException;
use App\Entry;
use App\Money;
use App\OracleAccountRepository;
use App\Tests\Support\AccountSeeder;
use App\Tests\Support\SqliteDatabase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('sqlite')]
final class SqliteAccountRepositoryTest extends TestCase
{
    private \PDO $pdo;
    private OracleAccountRepository $repo;

    protected function setUp(): void
    {
        $this->pdo = SqliteDatabase::create();   // fresh database for every test
        AccountSeeder::run($this->pdo);
        $this->repo = new OracleAccountRepository($this->pdo);
    }

    public function testAllReturnsTheAccountsOrderedByOwner(): void
    {
        // the seed inserts in owner order, so add one that belongs in the middle
        $this->repo->save(new Account('acc-carol', 'Carol', 'USD'));

        $owners = array_map(fn (Account $a) => $a->owner(), $this->repo->all());

        $this->assertSame(['Alice', 'Bob', 'Carol', 'Eve'], $owners);
    }

    public function testFindMapsOwnerCurrencyAndBalance(): void
    {
        $account = $this->repo->find('acc-eve');

        $this->assertSame('acc-eve', $account->id());
        $this->assertSame('Eve', $account->owner());
        $this->assertSame('EUR', $account->currency());
        $this->assertSame(5000, $account->balance()->amount);
    }

    public function testFindingAnUnknownIdThrows(): void
    {
        $this->expectException(AccountNotFoundException::class);

        $this->repo->find('no-such-id');
    }

    public function testSaveInsertsANewAccount(): void
    {
        $this->repo->save(new Account('acc-dan', 'Dan', 'GBP', Money::of(250, 'GBP')));

        $saved = $this->repo->find('acc-dan');

        $this->assertSame('Dan', $saved->owner());
        $this->assertSame('GBP', $saved->currency());
        $this->assertSame(250, $saved->balance()->amount);
    }

    public function testSaveUpdatesAnExistingAccountWithoutAddingARow(): void
    {
        $alice = $this->repo->find('acc-alice');
        $alice->deposit(Money::of(500, 'USD'));

        $this->repo->save($alice);

        $this->assertSame(10500, $this->repo->find('acc-alice')->balance()->amount);
        $this->assertCount(3, $this->repo->all());
    }

    public function testHistoryIsNewestFirst(): void
    {
        $history = $this->repo->history('acc-alice');

        $this->assertSame(['rent', 'salary'], $this->notes($history));
        $this->assertSame('withdraw', $history[0]->kind);
        $this->assertSame(2000, $history[0]->amount->amount);
        $this->assertSame(10000, $history[0]->balanceAfter->amount);
        $this->assertSame('2026-01-06 09:00:00', $history[0]->createdAt);
    }

    public function testSavingTheSameObjectTwiceDoesNotRepeatHistory(): void
    {
        $bob = $this->repo->find('acc-bob');
        $bob->deposit(Money::of(100, 'USD'), 'gift');

        $this->repo->save($bob);
        $this->repo->save($bob);

        $this->assertSame(['gift'], $this->notes($this->repo->history('acc-bob')));
    }

    public function testAFailedSaveChangesNothing(): void
    {
        $alice = $this->repo->find('acc-alice');
        $alice->deposit(Money::of(500, 'USD'), 'must not be saved');
        $tooLongId = new Account(str_repeat('x', 20), 'Zed', 'USD');

        try {
            $this->repo->save($alice, $tooLongId);   // Alice is written first, then the second one fails
            $this->fail('Expected PDOException');
        } catch (\PDOException) {
        }

        $this->assertSame(10000, $this->repo->find('acc-alice')->balance()->amount);
        $this->assertSame(['rent', 'salary'], $this->notes($this->repo->history('acc-alice')));
    }

    /**
     * @param Entry[] $history
     * @return string[]
     */
    private function notes(array $history): array
    {
        return array_map(fn (Entry $entry) => $entry->note, $history);
    }
}
