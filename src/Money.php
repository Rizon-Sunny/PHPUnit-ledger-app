<?php
declare(strict_types=1);

namespace App;

class Money
{
    private function __construct(
        public readonly int $amount,
        public readonly string $currency,
    ) {
    }

    public static function of(int $cents, string $currency): self
    {
        return new self($cents, strtoupper($currency));
    }

    public static function parse(string $text, string $currency): self
    {
        $text = trim($text);

        if (!preg_match('/^-?\d{1,12}(\.\d{1,2})?$/', $text)) {
            throw new \InvalidArgumentException('Enter an amount like 12.34');
        }

        $negative = str_starts_with($text, '-');
        $text = ltrim($text, '-');

        [$whole, $fraction] = array_pad(explode('.', $text), 2, '0');
        $cents = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');

        return self::of($negative ? -$cents : $cents, $currency);
    }

    public function add(Money $other): self
    {
        $this->assertSameCurrency($other);
        return new self($this->amount + $other->amount, $this->currency);
    }

    public function subtract(Money $other): self
    {
        $this->assertSameCurrency($other);
        return new self($this->amount - $other->amount, $this->currency);
    }

    public function isPositive(): bool
    {
        return $this->amount > 0;
    }

    public function isNegative(): bool
    {
        return $this->amount < 0;
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    public function equals(Money $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    public function greaterThan(Money $other): bool
    {
        $this->assertSameCurrency($other);
        return $this->amount > $other->amount;
    }

    public function format(): string
    {
        $abs = abs($this->amount);
        $sign = $this->amount < 0 ? '-' : '';
        $cents = str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);

        return $this->currency . ' ' . $sign . intdiv($abs, 100) . '.' . $cents;
    }

    private function assertSameCurrency(Money $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new CurrencyMismatchException(
                "Currencies do not match ({$this->currency} and {$other->currency})"
            );
        }
    }
}
