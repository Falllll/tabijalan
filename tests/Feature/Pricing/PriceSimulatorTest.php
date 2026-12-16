<?php

declare(strict_types=1);

use App\Modules\Pricing\Contracts\PriceProvider;
use App\Modules\Pricing\Contracts\RoutePoint;
use App\Modules\Pricing\Models\PricePoint;
use App\Modules\Pricing\Simulation\DummyPriceProvider;
use App\Modules\Pricing\Simulation\PriceSimulator;
use App\Modules\Pricing\Simulation\PriceWalk;
use App\Modules\Pricing\Simulation\Seasonality;
use App\Shared\Currency;
use App\Shared\PriceTier;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PriceHistorySeeder;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-10 09:20:00', 'UTC'));
    $this->kyoto = new RoutePoint('kyoto', 'JP', 35.0116, 135.7681);
});

it('seeds a starting history so a fresh database has points', function (): void {
    $this->seed(DatabaseSeeder::class);

    // 12 destinations × 3 tiers × 30 travel dates.
    expect(PricePoint::query()->count())->toBe(1080)
        ->and(PricePoint::query()->where('source', '!=', 'simulated')->count())->toBe(0);

    // Seeding again adds nothing.
    $this->seed(PriceHistorySeeder::class);
    expect(PricePoint::query()->count())->toBe(1080);
});

it('starts a series on the first quote and quotes its latest point afterwards', function (): void {
    $date = CarbonImmutable::parse('2027-03-01');
    $formula = (new DummyPriceProvider(new Seasonality))->hotelNight($this->kyoto, PriceTier::Mid, $date, Currency::JPY)->price->amount;

    $first = app(PriceProvider::class)->hotelNight($this->kyoto, PriceTier::Mid, $date, Currency::JPY);
    $point = PricePoint::query()->sole();

    // 50 days out: the days-to-departure curve gives 100%.
    expect($first->price->amount)->toBe($formula)
        ->and($first->source)->toBe('simulated')
        ->and($point->route_key)->toBe('hotel:kyoto:mid')
        ->and($point->base_minor)->toBe($formula);

    $this->travel(1)->hours();
    app(PriceSimulator::class)->tick(CarbonImmutable::now());
    $latest = PricePoint::query()->orderByDesc('observed_at')->firstOrFail();

    expect(app(PriceProvider::class)->hotelNight($this->kyoto, PriceTier::Mid, $date, Currency::JPY)->price->amount)
        ->toBe($latest->price_minor)
        ->and(PricePoint::query()->count())->toBe(2);
});

it('walks deterministically, one point per series per hour, and backfills', function (): void {
    app(PriceProvider::class)->hotelNight($this->kyoto, PriceTier::Mid, CarbonImmutable::parse('2027-03-01'), Currency::JPY);

    $simulator = app(PriceSimulator::class);
    expect($simulator->tick(CarbonImmutable::now()))->toBe(0); // this hour already has the starting point

    expect($simulator->backfill(24, CarbonImmutable::now()->addHours(24)))->toBe(24)
        ->and($simulator->backfill(24, CarbonImmutable::now()->addHours(24)))->toBe(0);

    $walk = PricePoint::query()->orderBy('observed_at')->pluck('walk_bps')->all();
    expect($walk)->toHaveCount(25)
        ->and(collect($walk)->unique()->count())->toBeGreaterThan(5)
        ->and(min($walk))->toBeGreaterThanOrEqual(8000)
        ->and(max($walk))->toBeLessThanOrEqual(12500);

    // Same inputs, same step: no rand() anywhere.
    expect(PriceWalk::step('hotel:kyoto:mid', '2027-03-01', 123))->toBe(PriceWalk::step('hotel:kyoto:mid', '2027-03-01', 123))
        ->and(PriceWalk::next(10000, 'hotel:kyoto:mid', '2027-03-01', 123))->toBe(PriceWalk::next(10000, 'hotel:kyoto:mid', '2027-03-01', 123));
});

it('prices close departures higher than far ones', function (): void {
    expect(PriceWalk::departureCurveBps(90))->toBeLessThan(PriceWalk::departureCurveBps(45))
        ->and(PriceWalk::departureCurveBps(45))->toBeLessThan(PriceWalk::departureCurveBps(20))
        ->and(PriceWalk::departureCurveBps(20))->toBeLessThan(PriceWalk::departureCurveBps(10))
        ->and(PriceWalk::departureCurveBps(10))->toBeLessThan(PriceWalk::departureCurveBps(3));
});

it('backfills from the command', function (): void {
    app(PriceProvider::class)->hotelNight($this->kyoto, PriceTier::Mid, CarbonImmutable::parse('2027-03-01'), Currency::JPY);

    // Series never reach back before their first point: 6 hours later, 6 hours of points.
    $this->travel(6)->hours();
    $this->artisan('prices:simulate', ['--hours' => 6])->assertSuccessful();
    expect(PricePoint::query()->count())->toBe(7);

    $this->artisan('prices:simulate', ['--hours' => 0])->assertFailed();
});
