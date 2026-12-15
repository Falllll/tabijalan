<?php

declare(strict_types=1);

use App\Modules\Pricing\Contracts\RoutePoint;
use App\Modules\Pricing\Simulation\DummyPriceProvider;
use App\Modules\Pricing\Simulation\Seasonality;
use App\Shared\Currency;
use App\Shared\PriceTier;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->provider = new DummyPriceProvider(new Seasonality);
    $this->cgk = new RoutePoint('CGK', 'ID', -6.125556, 106.655833);
    $this->hnd = new RoutePoint('HND', 'JP', 35.553333, 139.781111);
    $this->dps = new RoutePoint('DPS', 'ID', -8.748056, 115.167222);
    $this->tokyo = new RoutePoint('tokyo', 'JP', 35.6762, 139.6503);
    $this->kyoto = new RoutePoint('kyoto', 'JP', 35.0116, 135.7681);
});

it('gives the same price for the same route and date, every time', function (): void {
    $date = CarbonImmutable::parse('2027-06-10');

    $first = $this->provider->flight($this->cgk, $this->hnd, $date);
    $second = (new DummyPriceProvider(new Seasonality))->flight($this->cgk, $this->hnd, $date);

    expect($first->price->equals($second->price))->toBeTrue()
        ->and($first->routeKey)->toBe('flight:CGK-HND')
        ->and($first->source)->toBe('simulated')
        ->and($first->price->currency)->toBe(Currency::USD);
});

it('varies by date within the ±10% jitter band', function (): void {
    $prices = collect(range(0, 20))
        ->map(fn (int $d) => $this->provider->hotelNight($this->kyoto, PriceTier::Mid, CarbonImmutable::parse('2027-06-01')->addDays($d), Currency::JPY)->price->amount)
        ->unique();

    expect($prices->count())->toBeGreaterThan(1)
        ->and($prices->max() / $prices->min())->toBeLessThan(1.23);
});

it('charges more for longer flights', function (): void {
    $date = CarbonImmutable::parse('2027-06-10');

    // Jitter is ±10%, so a 6x longer route must still cost clearly more.
    expect($this->provider->flight($this->cgk, $this->hnd, $date)->price->amount)
        ->toBeGreaterThan($this->provider->flight($this->cgk, $this->dps, $date)->price->amount * 2);
});

it('prices intercity transport and hotels in the local currency', function (): void {
    $date = CarbonImmutable::parse('2027-06-10');

    $train = $this->provider->intercity($this->tokyo, $this->kyoto, $date, Currency::JPY);
    $hotel = $this->provider->hotelNight($this->kyoto, PriceTier::Luxury, $date, Currency::JPY);
    $budget = $this->provider->hotelNight($this->kyoto, PriceTier::Budget, $date, Currency::JPY);

    expect($train->price->currency)->toBe(Currency::JPY)
        ->and($train->routeKey)->toBe('transport:tokyo-kyoto')
        ->and($train->price->amount)->toBeGreaterThan(8000)->toBeLessThan(20000)
        ->and($hotel->routeKey)->toBe('hotel:kyoto:luxury')
        ->and($hotel->price->amount)->toBeGreaterThan($budget->price->amount * 3);
});

it('applies seasonality multipliers', function (string $region, string $date, int $bps): void {
    expect((new Seasonality)->multiplierBps($region, CarbonImmutable::parse($date)))->toBe($bps);
})->with([
    'JP sakura' => ['JP', '2027-04-02', 13000],
    'JP Golden Week' => ['JP', '2027-05-03', 14000],
    'JP Obon' => ['JP', '2027-08-15', 13000],
    'JP New Year wraps the year' => ['JP', '2027-01-02', 13500],
    'JP quiet June' => ['JP', '2027-06-10', 10000],
    'ID school holidays' => ['ID', '2027-07-01', 12000],
    'ID December' => ['ID', '2027-12-24', 12000],
    'ID quiet March' => ['ID', '2027-03-10', 10000],
    'JP dates do not affect ID' => ['ID', '2027-05-03', 10000],
]);
