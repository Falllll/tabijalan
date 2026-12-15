<?php

declare(strict_types=1);

namespace App\Shared;

use InvalidArgumentException;

/**
 * An amount of money in integer minor units. No floats anywhere: arithmetic is integer, and
 * rounding (half-up, i.e. half away from zero) happens only at a percentage or conversion step.
 */
final readonly class Money
{
    public function __construct(
        public int $amount,
        public Currency $currency,
    ) {}

    public static function zero(Currency $currency): self
    {
        return new self(0, $currency);
    }

    public function plus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount + $other->amount, $this->currency);
    }

    public function minus(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->amount - $other->amount, $this->currency);
    }

    public function times(int $factor): self
    {
        return new self($this->amount * $factor, $this->currency);
    }

    /**
     * Multiply by basis points (10000 = 100%), rounding half-up once.
     * Example: 1000 × 11500 bps = 1150.
     */
    public function timesBasisPoints(int $basisPoints): self
    {
        return new self(self::divideRoundHalfUp($this->amount * $basisPoints, 10000), $this->currency);
    }

    public function isGreaterThan(self $other): bool
    {
        $this->assertSameCurrency($other);

        return $this->amount > $other->amount;
    }

    public function isZero(): bool
    {
        return $this->amount === 0;
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency && $this->amount === $other->amount;
    }

    /**
     * Integer division rounded half away from zero: 5/2 = 3, -5/2 = -3, 4/3 = 1.
     */
    public static function divideRoundHalfUp(int $numerator, int $denominator): int
    {
        if ($denominator <= 0) {
            throw new InvalidArgumentException('Denominator must be positive.');
        }

        $sign = $numerator < 0 ? -1 : 1;
        $absolute = abs($numerator);

        return $sign * intdiv(2 * $absolute + $denominator, 2 * $denominator);
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException("Cannot combine {$this->currency->value} with {$other->currency->value}; convert first.");
        }
    }
}
