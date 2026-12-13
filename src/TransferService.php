<?php
declare(strict_types=1);

namespace App;

class TransferService
{
    public function transfer(Account $from, Account $to, Money $amount): void
    {
        // check everything first ...
        if ($from->id() === $to->id()) {
            throw new \InvalidArgumentException('Choose two different accounts');
        }
        if (!$amount->isPositive()) {
            throw new \InvalidArgumentException('Amount must be greater than zero');
        }
        if ($amount->currency !== $from->currency() || $amount->currency !== $to->currency()) {
            throw new CurrencyMismatchException(
                "Currencies do not match ({$from->currency()} and {$to->currency()})"
            );
        }
        if ($amount->greaterThan($from->balance())) {
            throw new InsufficientFundsException(
                "Insufficient funds: balance is {$from->balance()->format()}"
            );
        }

        // ... then change the balances
        $from->withdraw($amount, 'Transfer to ' . $to->owner());
        $to->deposit($amount, 'Transfer from ' . $from->owner());
    }
}
