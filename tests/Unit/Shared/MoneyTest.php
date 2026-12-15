<?php

declare(strict_types=1);

use App\Shared\Currency;
use App\Shared\Money;

it('adds, subtracts and multiplies in integer minor units', function (): void {
    $a = new Money(1500, Currency::JPY);
    $b = new Money(700, Currency::JPY);

    expect($a->plus($b)->amount)->toBe(2200)
        ->and($a->minus($b)->amount)->toBe(800)
        ->and($a->times(3)->amount)->toBe(4500)
        ->and($a->plus($b)->currency)->toBe(Currency::JPY);
});

it('refuses to mix currencies', function (): void {
    (new Money(1, Currency::JPY))->plus(new Money(1, Currency::IDR));
})->throws(InvalidArgumentException::class, 'convert first');

it('applies basis points with half-up rounding', function (int $amount, int $bps, int $expected): void {
    expect((new Money($amount, Currency::IDR))->timesBasisPoints($bps)->amount)->toBe($expected);
})->with([
    '15% markup' => [1000, 11500, 1150],
    'rounds .5 up' => [1, 15000, 2],          // 1.5 -> 2
    'rounds below .5 down' => [1, 14999, 1],  // 1.4999 -> 1
    'zero markup' => [12345, 10000, 12345],
    'negative rounds away from zero' => [-1, 15000, -2],
    'large IDR amount' => [45_000_000_000, 11500, 51_750_000_000],
]);

it('divides with half-up rounding', function (int $n, int $d, int $expected): void {
    expect(Money::divideRoundHalfUp($n, $d))->toBe($expected);
})->with([
    [5, 2, 3], [4, 3, 1], [7, 2, 4], [-5, 2, -3], [0, 7, 0], [10, 5, 2],
]);

it('compares amounts', function (): void {
    $big = new Money(10, Currency::USD);
    $small = new Money(9, Currency::USD);

    expect($big->isGreaterThan($small))->toBeTrue()
        ->and($small->isGreaterThan($big))->toBeFalse()
        ->and($big->equals(new Money(10, Currency::USD)))->toBeTrue()
        ->and(Money::zero(Currency::USD)->isZero())->toBeTrue();
});
