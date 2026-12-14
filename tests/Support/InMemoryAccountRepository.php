<?php
declare(strict_types=1);

namespace App\Tests\Support;

use App\Account;
use App\AccountNotFoundException;
use App\AccountRepository;

// A fake: keeps accounts in an array instead of a database.
final class InMemoryAccountRepository implements AccountRepository
{
    private array $accounts = [];

    public function all(): array
    {
        return array_values($this->accounts);
    }

    public function find(string $id): Account
    {
        if (!isset($this->accounts[$id])) {
            throw new AccountNotFoundException('Account not found');
        }

        return clone $this->accounts[$id];   // a copy, like a row loaded from a database
    }

    public function save(Account ...$accounts): void
    {
        foreach ($accounts as $account) {
            $this->accounts[$account->id()] = clone $account;
        }
    }

    public function history(string $accountId): array
    {
        return [];   // not needed for this test
    }
}
