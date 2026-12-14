<?php
declare(strict_types=1);

namespace App;

class Account
{
    private string $currency;
    private Money $balance;
    private array $newEntries = [];   // history lines not saved yet

    public function __construct(
        private string $id,
        private string $owner,
        string $currency,
        ?Money $balance = null,
    ) {
        $this->owner = trim($owner);
        if ($this->owner === '') {
            throw new \InvalidArgumentException('Owner name is required');
        }
        if (strlen($this->owner) > 100) {   // the column holds 100 bytes
            throw new \InvalidArgumentException('Owner name is too long');
        }

        $this->currency = strtoupper($currency);
        $this->balance = $balance ?? Money::of(0, $this->currency);

        if ($this->balance->currency !== $this->currency) {
            throw new CurrencyMismatchException(
                "Balance currency ({$this->balance->currency}) does not match the account ({$this->currency})"
            );
        }
        if ($this->balance->isNegative()) {
            throw new \InvalidArgumentException('Balance cannot be negative');
        }
    }

    public function id(): string
    {
        return $this->id;
    }

    public function owner(): string
    {
        return $this->owner;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function balance(): Money
    {
        return $this->balance;
    }

    public function deposit(Money $amount, string $note = ''): void
    {
        $this->checkAmount($amount);
        $this->balance = $this->balance->add($amount);
        $this->newEntries[] = new Entry('deposit', $amount, $this->balance, $note);
    }

    public function withdraw(Money $amount, string $note = ''): void
    {
        $this->checkAmount($amount);
        if ($amount->greaterThan($this->balance)) {
            throw new InsufficientFundsException(
                "Insufficient funds: balance is {$this->balance->format()}"
            );
        }
        $this->balance = $this->balance->subtract($amount);
        $this->newEntries[] = new Entry('withdraw', $amount, $this->balance, $note);
    }

    /** History lines made since the account was loaded or last saved. */
    public function newEntries(): array
    {
        return $this->newEntries;
    }

    public function clearNewEntries(): void
    {
        $this->newEntries = [];
    }

    private function checkAmount(Money $amount): void
    {
        if (!$amount->isPositive()) {
            throw new \InvalidArgumentException('Amount must be greater than zero');
        }
        if ($amount->currency !== $this->currency) {
            throw new CurrencyMismatchException(
                "Currencies do not match ({$this->currency} and {$amount->currency})"
            );
        }
    }
}
