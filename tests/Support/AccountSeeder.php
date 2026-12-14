<?php
declare(strict_types=1);

namespace App\Tests\Support;

// Fixed test data. Money is in cents.
//   acc-alice  USD 100.00  two history lines
//   acc-bob    USD 0.00    no history
//   acc-eve    EUR 50.00   no history
// Plain SQL on purpose: a broken save() must not break the seed.
final class AccountSeeder
{
    public static function run(\PDO $pdo): void
    {
        $account = $pdo->prepare(
            'INSERT INTO accounts (id, owner, currency, balance) VALUES (?, ?, ?, ?)'
        );
        $account->execute(['acc-alice', 'Alice', 'USD', 10000]);
        $account->execute(['acc-bob', 'Bob', 'USD', 0]);
        $account->execute(['acc-eve', 'Eve', 'EUR', 5000]);

        $line = $pdo->prepare(
            'INSERT INTO transactions (account_id, kind, amount, balance_after, note, created_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        // oldest first: history() orders by id
        $line->execute(['acc-alice', 'deposit', 12000, 12000, 'salary', '2026-01-05 09:00:00']);
        $line->execute(['acc-alice', 'withdraw', 2000, 10000, 'rent', '2026-01-06 09:00:00']);
    }
}
