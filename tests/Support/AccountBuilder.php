<?php
declare(strict_types=1);

namespace App\Tests\Support;

use App\Account;
use App\Money;

/** Builds accounts for tests. Say only what the test depends on; defaults cover the rest. */
final class AccountBuilder
{
    private string $id = 'acc-1';
    private string $owner = 'Alice';
    private string $currency = 'USD';
    private int $cents = 0;

    public static function anAccount(): self
    {
        return new self();
    }

    public function withId(string $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function ownedBy(string $owner): self
    {
        $this->owner = $owner;
        return $this;
    }

    public function inCurrency(string $currency): self
    {
        $this->currency = $currency;
        return $this;
    }

    public function withBalance(int $cents): self
    {
        $this->cents = $cents;
        return $this;
    }

    public function build(): Account
    {
        return new Account($this->id, $this->owner, $this->currency, Money::of($this->cents, $this->currency));
    }
}
