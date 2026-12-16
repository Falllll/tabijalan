<?php

declare(strict_types=1);

use App\Modules\Catalogue\Models\Airport;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

/** @param  array<string, mixed>  $overrides */
function routedPlan(object $test, array $overrides, string $key): TestResponse
{
    return $test->postJson('/v1/plans', array_replace([
        'region' => 'JP', 'origin' => 'CGK', 'startDate' => CarbonImmutable::today()->addDays(90)->toDateString(),
        'days' => 6, 'travellers' => 2, 'budget' => ['amount' => 45000000, 'currency' => 'IDR'],
        'interests' => ['culture', 'food'], 'pace' => 'normal', 'hotelTier' => 'mid',
    ], $overrides), bearer(issueToken()) + ['Idempotency-Key' => $key])->assertCreated();
}

/** @return list<array{kind: string, title: string, day: int}> */
function itemsOf(TestResponse $response): array
{
    return collect($response->json('data.days'))
        ->flatMap(fn (array $day) => collect($day['items'])->map(fn (array $i) => ['kind' => $i['kind'], 'title' => $i['title'], 'day' => $day['dayNumber']]))
        ->values()->all();
}

it('seeds which airports take international flights', function (): void {
    expect(Airport::query()->where('code', 'ITM')->value('is_international'))->toBeFalsy()
        ->and(Airport::query()->where('code', 'KIX')->value('is_international'))->toBeTruthy()
        ->and(Airport::query()->where('code', 'LBJ')->value('is_international'))->toBeFalsy();
});

it('flies in and out of international airports on a trip from abroad, never the domestic ITM', function (): void {
    // Kyoto and Osaka (both ITM in the catalogue) with packed days: the gateway must be KIX.
    $items = itemsOf(routedPlan($this, ['interests' => ['nightlife', 'food'], 'days' => 2, 'pace' => 'normal'], 'gateway-0001'));
    $flights = collect($items)->where('kind', 'flight')->pluck('title')->all();

    expect($flights)->each->not->toContain('ITM')
        ->and(collect($flights)->first(fn (string $t) => str_starts_with($t, 'Flight CGK')))->not->toBeNull()
        ->and(collect($flights)->last())->toEndWith('→ CGK');
});

it('uses KIX plus a ground transfer for an Osaka trip from abroad, and the city airport for a domestic one', function (): void {
    $titles = collect(itemsOf(routedPlan($this, ['interests' => ['nightlife', 'food'], 'days' => 2], 'gateway-0002')))
        ->whereIn('kind', ['flight', 'transport'])->pluck('title')->all();

    expect($titles)->toBe(['Flight CGK → KIX', 'Transport KIX → Osaka', 'Transport Osaka → KIX', 'Flight KIX → CGK']);

    // From Tokyo (same region): a domestic trip may use ITM, Osaka's own airport.
    $domestic = collect(itemsOf(routedPlan($this, ['origin' => 'HND', 'interests' => ['nightlife', 'food'], 'days' => 2, 'budget' => ['amount' => 300000, 'currency' => 'JPY']], 'gateway-0003')))
        ->whereIn('kind', ['flight', 'transport'])->pluck('title')->all();

    expect($domestic)->toBe(['Flight HND → ITM', 'Flight ITM → HND']);
});

it('prices Naha to mainland Japan as a domestic flight, not ground transport', function (): void {
    $response = routedPlan($this, [], 'island-0001');
    $days = collect($response->json('data.days'));
    $slugs = $days->pluck('destination.slug')->all();

    expect($slugs)->toContain('naha');

    // The day the trip leaves Naha starts with a flight from OKA.
    $leaveIndex = collect($slugs)->search(fn ($slug, $i) => $i > 0 && $slugs[$i - 1] === 'naha' && $slug !== 'naha');
    $moveDay = $days[$leaveIndex];
    expect($moveDay['items'][0]['kind'])->toBe('flight')
        ->and($moveDay['items'][0]['title'])->toStartWith('Flight OKA →');
});

it('flies between Bali, Lombok and Labuan Bajo', function (): void {
    $response = routedPlan($this, [
        'region' => 'ID', 'origin' => 'CGK', 'days' => 9, 'interests' => ['beach', 'nature', 'adventure'], 'pace' => 'relaxed',
        'budget' => ['amount' => 60000000, 'currency' => 'IDR'],
    ], 'island-0002');

    $days = collect($response->json('data.days'));
    $islandSlugs = ['ubud', 'lombok', 'labuan-bajo'];

    foreach ($days as $i => $day) {
        if ($i === 0 || $days[$i - 1]['destination']['slug'] === $day['destination']['slug']) {
            continue;
        }
        $from = $days[$i - 1]['destination']['slug'];
        $to = $day['destination']['slug'];
        if (in_array($from, $islandSlugs, true) || in_array($to, $islandSlugs, true)) {
            expect(collect($day['items'])->where('kind', 'transport')->all())->toBe([], "{$from} → {$to} should be a flight")
                ->and(collect($day['items'])->where('kind', 'flight')->count())->toBeGreaterThan(0);
        }
    }
});
