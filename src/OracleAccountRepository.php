<?php
declare(strict_types=1);

namespace App;

class OracleAccountRepository implements AccountRepository
{
    public function __construct(private \PDO $pdo)
    {
    }

    public function all(): array
    {
        $rows = $this->pdo->query('SELECT id, owner, currency, balance FROM accounts ORDER BY owner, id');

        return array_map([$this, 'toAccount'], $rows->fetchAll(\PDO::FETCH_ASSOC));
    }

    public function find(string $id): Account
    {
        $stmt = $this->pdo->prepare('SELECT id, owner, currency, balance FROM accounts WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new AccountNotFoundException('Account not found');
        }

        return $this->toAccount($row);
    }

    public function save(Account ...$accounts): void
    {
        // one transaction: balances and history lines are all saved, or none
        $this->pdo->beginTransaction();

        try {
            foreach ($accounts as $account) {
                $this->saveOne($account);
                $this->saveEntries($account);
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        foreach ($accounts as $account) {
            $account->clearNewEntries();
        }
    }

    public function history(string $accountId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT kind, amount, balance_after, note, TO_CHAR(created_at, 'YYYY-MM-DD HH24:MI:SS') AS created
             FROM transactions WHERE account_id = :id ORDER BY id DESC"
        );
        $stmt->execute(['id' => $accountId]);

        $currency = $this->find($accountId)->currency();
        $entries = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $row = array_change_key_case($row, CASE_LOWER);
            $entries[] = new Entry(
                $row['kind'],
                Money::of((int) $row['amount'], $currency),
                Money::of((int) $row['balance_after'], $currency),
                (string) $row['note'],
                $row['created'],
            );
        }

        return $entries;
    }

    private function saveOne(Account $account): void
    {
        $values = [
            'id' => $account->id(),
            'owner' => $account->owner(),
            'balance' => $account->balance()->amount,
        ];

        $update = $this->pdo->prepare('UPDATE accounts SET owner = :owner, balance = :balance WHERE id = :id');
        $update->execute($values);

        if ($update->rowCount() === 0) {
            $insert = $this->pdo->prepare(
                'INSERT INTO accounts (id, owner, currency, balance) VALUES (:id, :owner, :currency, :balance)'
            );
            $insert->execute($values + ['currency' => $account->currency()]);
        }
    }

    private function saveEntries(Account $account): void
    {
        $insert = $this->pdo->prepare(
            'INSERT INTO transactions (account_id, kind, amount, balance_after, note)
             VALUES (:account_id, :kind, :amount, :balance_after, :note)'
        );

        foreach ($account->newEntries() as $entry) {
            $insert->execute([
                'account_id' => $account->id(),
                'kind' => $entry->kind,
                'amount' => $entry->amount->amount,
                'balance_after' => $entry->balanceAfter->amount,
                'note' => $entry->note,
            ]);
        }
    }

    private function toAccount(array $row): Account
    {
        $row = array_change_key_case($row, CASE_LOWER);   // Oracle returns column names in capitals
        $currency = trim($row['currency']);

        return new Account($row['id'], $row['owner'], $currency, Money::of((int) $row['balance'], $currency));
    }
}
