<?php
declare(strict_types=1);

namespace App;

// One line in an account's history: a deposit or a withdrawal.
class Entry
{
    public function __construct(
        public readonly string $kind,          // 'deposit' or 'withdraw'
        public readonly Money $amount,
        public readonly Money $balanceAfter,
        public readonly string $note = '',
        public readonly string $createdAt = '',   // filled in by the database
    ) {
    }
}
