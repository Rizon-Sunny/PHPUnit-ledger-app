<?php
declare(strict_types=1);

namespace App\Tests\Integration\Services;

use App\InsufficientFundsException;
use App\Money;
use App\OracleAccountRepository;
use App\TransferService;
use App\Tests\Support\AccountSeeder;
use App\Tests\Support\SqliteDatabase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

// The same steps as the /transfer route: find, transfer, save. Real classes, SQLite database.
#[Group('sqlite')]
final class TransferServiceTest extends TestCase
{
    private \PDO $pdo;
    private OracleAccountRepository $repo;

    protected function setUp(): void
    {
        $this->pdo = SqliteDatabase::create();
        AccountSeeder::run($this->pdo);
        $this->repo = new OracleAccountRepository($this->pdo);
    }

    private function transfer(string $fromId, string $toId, int $cents): void
    {
        $from = $this->repo->find($fromId);
        $to = $this->repo->find($toId);

        (new TransferService())->transfer($from, $to, Money::of($cents, 'USD'));
        $this->repo->save($from, $to);
    }

    private function storedBalance(string $id): int
    {
        return $this->repo->find($id)->balance()->amount;
    }

    public function testTransferIsStored(): void
    {
        $this->transfer('acc-alice', 'acc-bob', 4000);

        $this->assertSame(6000, $this->storedBalance('acc-alice'));
        $this->assertSame(4000, $this->storedBalance('acc-bob'));
        $this->assertSame('Transfer to Bob', $this->repo->history('acc-alice')[0]->note);
        $this->assertSame('Transfer from Alice', $this->repo->history('acc-bob')[0]->note);
    }

    public function testRefusedTransferStoresNothing(): void
    {
        try {
            $this->transfer('acc-alice', 'acc-bob', 10001);
            $this->fail('Expected InsufficientFundsException');
        } catch (InsufficientFundsException) {
        }

        $this->assertSame(10000, $this->storedBalance('acc-alice'));
        $this->assertSame(0, $this->storedBalance('acc-bob'));
        $this->assertCount(2, $this->repo->history('acc-alice'));
        $this->assertSame([], $this->repo->history('acc-bob'));
    }

    public function testWhenTheReceiverCannotBeSavedTheSenderKeepsTheMoney(): void
    {
        // make the database refuse Bob's update; Alice is saved first
        $this->pdo->exec(
            "CREATE TRIGGER refuse_bob BEFORE UPDATE ON accounts WHEN NEW.id = 'acc-bob'
             BEGIN SELECT RAISE(ABORT, 'refused by test'); END"
        );

        try {
            $this->transfer('acc-alice', 'acc-bob', 4000);
            $this->fail('Expected PDOException');
        } catch (\PDOException) {
        }

        $this->assertSame(10000, $this->storedBalance('acc-alice'));
        $this->assertSame(0, $this->storedBalance('acc-bob'));
        $this->assertCount(2, $this->repo->history('acc-alice'));
    }
}
