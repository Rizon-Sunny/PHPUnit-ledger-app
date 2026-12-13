<?php
declare(strict_types=1);

namespace App;

interface AccountRepository
{
    /** @return Account[] */
    public function all(): array;

    /** @throws AccountNotFoundException */
    public function find(string $id): Account;

    public function save(Account ...$accounts): void;

    /** @return Entry[] newest first */
    public function history(string $accountId): array;
}
