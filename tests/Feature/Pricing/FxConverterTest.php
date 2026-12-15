<?php

declare(strict_types=1);

use App\Modules\Pricing\Contracts\FxConverter;
use App\Shared\Currency;
use App\Shared\Money;
use Database\Seeders\FxRateSeeder;

beforeEach(function (): void {
    $this->seed(FxRateSeeder::class);
    $this->fx = app(FxConverter::class);
});

it('converts between currencies with different minor units', function (Money $from, Currency $to, int $expected): void {
    expect($this->fx->convert($from, $to)->amount)->toBe($expected)
        ->and($this->fx->convert($from, $to)->currency)->toBe($to);
})->with([
    '$1.00 to IDR' => [new Money(100, Currency::USD), Currency::IDR, 16600],
    '$1.00 to JPY' => [new Money(100, Currency::USD), Currency::JPY, 155],
    '¥155 to USD cents' => [new Money(155, Currency::JPY), Currency::USD, 100],
    '¥1 to IDR (cross via USD)' => [new Money(1, Currency::JPY), Currency::IDR, 107],     // 107.096…
    'Rp1,000 to JPY rounds half-up' => [new Money(1000, Currency::IDR), Currency::JPY, 9],  // 9.337…
    'Rp83 to USD cents rounds half-up' => [new Money(83, Currency::IDR), Currency::USD, 1],  // 0.5 -> 1
]);

it('returns the same money when the currency already matches', function (): void {
    $money = new Money(42, Currency::JPY);

    expect($this->fx->convert($money, Currency::JPY))->toBe($money);
});
