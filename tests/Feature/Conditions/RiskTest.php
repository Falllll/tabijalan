<?php

declare(strict_types=1);

use App\Modules\Catalogue\Contracts\CatalogueReader;
use App\Modules\Catalogue\Models\Attraction;
use App\Modules\Catalogue\Models\Destination;
use App\Modules\Conditions\Contracts\AlertLevel;
use App\Modules\Conditions\Contracts\ConditionsReader;
use App\Modules\Conditions\Contracts\DailyForecast;
use App\Modules\Conditions\Contracts\HazardAlertChanged;
use App\Modules\Conditions\Contracts\HazardEvent;
use App\Modules\Conditions\Contracts\HazardProvider;
use App\Modules\Conditions\Contracts\WatchedDestinations;
use App\Modules\Conditions\Contracts\WeatherProvider;
use App\Modules\Conditions\Fakes\FakeHazardProvider;
use App\Modules\Conditions\Fakes\FakeWeatherProvider;
use App\Modules\Conditions\Models\ConditionSync;
use App\Modules\Conditions\Models\HazardAlert;
use App\Modules\Conditions\Models\WeatherForecast;
use App\Modules\Conditions\Services\AllDestinations;
use App\Modules\Conditions\Services\HazardPoller;
use App\Modules\Conditions\Services\WeatherRefresher;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->weather = new FakeWeatherProvider;
    $this->hazards = new FakeHazardProvider;
    app()->instance(WeatherProvider::class, $this->weather);
    app()->instance(HazardProvider::class, $this->hazards);
});

function kyoto(): Destination
{
    return Destination::query()->where('slug', 'kyoto')->firstOrFail();
}

function seedAlert(string $level, float $lat, float $lng, CarbonImmutable $from, ?CarbonImmutable $to, string $id = 'TEST-1'): HazardAlert
{
    $alert = new HazardAlert;
    $alert->forceFill([
        'source' => 'gdacs', 'external_id' => $id, 'type' => 'earthquake', 'level' => $level,
        'title' => 'Earthquake in Japan', 'latitude' => $lat, 'longitude' => $lng, 'affected_radius_km' => 150,
        'starts_at' => $from, 'ends_at' => $to, 'url' => 'https://www.gdacs.org/report.aspx?eventid=1&eventtype=EQ',
        'fetched_at' => CarbonImmutable::now(),
    ])->save();

    return $alert;
}

/** @return array<string, mixed> a plan whose day 3 is in Kyoto: arrive at ITM, nature only (Osaka has no nature tag) */
function kyotoPlanBody(string $startDate): array
{
    return [
        'region' => 'JP', 'origin' => 'ITM', 'startDate' => $startDate, 'days' => 18, 'travellers' => 2,
        'budget' => ['amount' => 900000, 'currency' => 'JPY'], 'interests' => ['nature'], 'pace' => 'relaxed', 'hotelTier' => 'mid',
    ];
}

it('makes day 3 high when a red alert lies next to Kyoto on that day (M3 done-when)', function (): void {
    ConditionSync::recordSuccess(ConditionSync::HAZARDS);
    $start = CarbonImmutable::today()->addDays(30);
    $day3 = $start->addDays(2)->toDateString();

    // 10 km from Kyoto, active only during day 3 in Japan time.
    seedAlert('red', 35.05, 135.85, CarbonImmutable::parse($day3.' 00:00', 'Asia/Tokyo')->utc(), CarbonImmutable::parse($day3.' 23:00', 'Asia/Tokyo')->utc());

    $response = $this->postJson('/v1/plans', kyotoPlanBody($start->toDateString()), bearer(issueToken()) + ['Idempotency-Key' => 'risk-0001'])
        ->assertCreated();

    $days = collect($response->json('data.days'));
    $third = $days->firstWhere('dayNumber', 3);

    expect($third['destination']['slug'])->toBe('kyoto')
        ->and($third['riskLevel'])->toBe('high')
        ->and($third['flags'][0])->toMatchArray([
            'type' => 'earthquake', 'level' => 'red', 'title' => 'Earthquake in Japan', 'source' => 'gdacs',
            'url' => 'https://www.gdacs.org/report.aspx?eventid=1&eventtype=EQ',
        ])
        ->and($third['flags'][0]['distanceKm'])->toBeGreaterThan(5)->toBeLessThan(15)
        ->and($third['flags'][0]['asOf'])->toMatch('/Z$/')
        // The alert is over by day 4; other Kyoto days stay low.
        ->and($days->firstWhere('dayNumber', 2)['riskLevel'])->toBe('low')
        ->and($days->firstWhere('dayNumber', 4)['riskLevel'])->toBe('low')
        ->and($response->json('data.riskLevel'))->toBe('high')
        ->and($response->json('data.riskNotice'))->toContain('Check official advisories');

    $kyotoReasons = collect($response->json('data.cities'))->firstWhere('destination.slug', 'kyoto')['reasons'];
    expect($kyotoReasons)->toContain('red earthquake alert nearby');
    expect(collect($response->json('data.cities'))->firstWhere('destination.slug', 'sapporo')['reasons'])->toContain('no active alerts');
});

it('ignores alerts that are too far away or not active that day', function (): void {
    ConditionSync::recordSuccess(ConditionSync::HAZARDS);
    $date = CarbonImmutable::today()->addDays(40)->toDateString();
    seedAlert('red', 43.06, 141.35, CarbonImmutable::parse($date)->subDay(), CarbonImmutable::parse($date)->addDay(), 'FAR'); // Sapporo, ~1000 km
    seedAlert('red', 35.02, 135.77, CarbonImmutable::parse($date)->subDays(5), CarbonImmutable::parse($date)->subDays(2), 'OVER'); // ended

    $day = app(ConditionsReader::class)->forDestination(app(CatalogueReader::class)->destinationsInRegion('JP')[1], [$date]);

    expect(app(CatalogueReader::class)->destinationsInRegion('JP')[1]->slug)->toBe('kyoto')
        ->and($day[$date]->risk?->value)->toBe('low')
        ->and($day[$date]->flags)->toBe([]);
});

it('uses orange for medium and the destination time zone for day boundaries', function (): void {
    ConditionSync::recordSuccess(ConditionSync::HAZARDS);
    $date = CarbonImmutable::today()->addDays(40)->toDateString();
    // Starts 23:30 Japan time on $date = 14:30 UTC: it belongs to that local day.
    seedAlert('orange', 35.02, 135.77, CarbonImmutable::parse($date.' 23:30', 'Asia/Tokyo')->utc(), null);
    $kyoto = collect(app(CatalogueReader::class)->allDestinations())->firstWhere('slug', 'kyoto');

    $previous = CarbonImmutable::parse($date)->subDay()->toDateString();
    $days = app(ConditionsReader::class)->forDestination($kyoto, [$previous, $date]);

    expect($days[$previous]->risk?->value)->toBe('low')
        ->and($days[$date]->risk?->value)->toBe('medium')
        ->and($days[$date]->flags[0]->level)->toBe(AlertLevel::Orange);
});

it('raises low to medium on heavy rain or thunderstorms and prefers indoor attractions on rainy days', function (): void {
    ConditionSync::recordSuccess(ConditionSync::HAZARDS);
    $kyotoModel = kyoto();
    $start = CarbonImmutable::now('Asia/Tokyo')->addDays(3)->startOfDay();
    for ($i = 0; $i < 3; $i++) {
        $this->weather->set($kyotoModel->id, new DailyForecast($start->addDays($i)->toDateString(), 12.0, 5.0, 10, 1));
    }
    $this->weather->set($kyotoModel->id, new DailyForecast($start->toDateString(), 10.0, 6.0, 90, 63));
    $this->weather->set($kyotoModel->id, new DailyForecast($start->addDay()->toDateString(), 15.0, 9.0, 40, 95));
    app(WeatherRefresher::class)->refresh(app(CatalogueReader::class)->allDestinations());

    $kyoto = collect(app(CatalogueReader::class)->allDestinations())->firstWhere('slug', 'kyoto');
    $dates = [$start->toDateString(), $start->addDay()->toDateString(), $start->addDays(2)->toDateString()];
    $days = app(ConditionsReader::class)->forDestination($kyoto, $dates);

    expect($days[$dates[0]]->risk?->value)->toBe('medium')
        ->and($days[$dates[0]]->flags[0]->type)->toBe('heavy_rain')
        ->and($days[$dates[0]]->weather?->toArray())->toMatchArray(['precipitationProbability' => 90, 'stale' => false, 'source' => 'open-meteo'])
        ->and($days[$dates[1]]->risk?->value)->toBe('medium')
        ->and($days[$dates[1]]->flags[0]->type)->toBe('thunderstorm')
        ->and($days[$dates[2]]->risk?->value)->toBe('low');

    // Rain everywhere on one day: a 1-day trip puts the indoor attractions first.
    foreach (Destination::query()->get() as $destination) {
        $this->weather->set($destination->id, new DailyForecast($dates[0], 10.0, 6.0, 70, 61));
    }
    app(WeatherRefresher::class)->refresh(app(CatalogueReader::class)->allDestinations());

    $response = $this->postJson('/v1/plans', [
        'region' => 'JP', 'origin' => 'ITM', 'startDate' => $dates[0], 'days' => 1, 'travellers' => 1,
        'budget' => ['amount' => 100000, 'currency' => 'JPY'], 'interests' => ['food', 'history', 'family'], 'pace' => 'packed', 'hotelTier' => 'mid',
    ], bearer(issueToken()) + ['Idempotency-Key' => 'rain-0001'])->assertCreated();

    $indoor = collect($response->json('data.days.0.items'))->where('kind', 'attraction')
        ->map(fn (array $item): bool => Attraction::query()->findOrFail($item['attractionId'])->is_indoor)->values()->all();

    expect($response->json('data.days.0.weather.precipitationProbability'))->toBe(70)
        ->and($indoor)->not->toBeEmpty()
        ->and($indoor[0])->toBeTrue()
        // Never an outdoor attraction before an indoor one.
        ->and($indoor)->toBe(collect($indoor)->sortDesc()->values()->all());
});

it('keeps serving the last forecast as stale when the weather feed is down, and never fails a plan', function (): void {
    ConditionSync::recordSuccess(ConditionSync::HAZARDS);
    app(WeatherRefresher::class)->refresh(app(CatalogueReader::class)->allDestinations());
    $fetched = WeatherForecast::query()->firstOrFail()->fetched_at;

    $this->travel(2)->hours();
    $this->weather->failing = true;
    expect(app(WeatherRefresher::class)->refresh(app(CatalogueReader::class)->allDestinations()))->toBe(0)
        ->and(ConditionSync::for(ConditionSync::WEATHER)?->isFailing())->toBeTrue();

    $start = CarbonImmutable::now('Asia/Tokyo')->addDays(2)->toDateString();
    $response = $this->postJson('/v1/plans', [
        'region' => 'JP', 'origin' => 'CGK', 'startDate' => $start, 'days' => 4, 'travellers' => 2,
        'budget' => ['amount' => 45000000, 'currency' => 'IDR'], 'interests' => ['culture', 'food'], 'pace' => 'normal', 'hotelTier' => 'mid',
    ], bearer(issueToken()) + ['Idempotency-Key' => 'stale-0001'])->assertCreated();

    $weather = $response->json('data.days.0.weather');
    expect($weather['stale'])->toBeTrue()
        ->and($weather['asOf'])->toBe($fetched->utc()->format('Y-m-d\TH:i:s\Z'))
        ->and($response->json('data.days.0.riskLevel'))->toBe('low');
});

it('marks days without stored data as not assessed instead of failing', function (): void {
    // Hazard feed never answered.
    $kyoto = collect(app(CatalogueReader::class)->allDestinations())->firstWhere('slug', 'kyoto');
    $date = CarbonImmutable::today()->addDays(40)->toDateString();
    $day = app(ConditionsReader::class)->forDestination($kyoto, [$date])[$date];
    expect($day->risk)->toBeNull()->and($day->flags[0]->type)->toBe('conditions_unavailable');

    // Hazards fine, but a day inside the forecast window has no forecast.
    ConditionSync::recordSuccess(ConditionSync::HAZARDS);
    $soon = CarbonImmutable::now('Asia/Tokyo')->addDays(3)->toDateString();
    $day = app(ConditionsReader::class)->forDestination($kyoto, [$soon])[$soon];
    expect($day->risk)->toBeNull()->and($day->weather)->toBeNull()->and($day->flags[0]->type)->toBe('conditions_unavailable');
});

it('applies seeded demo advisories to their destination', function (): void {
    ConditionSync::recordSuccess(ConditionSync::HAZARDS);
    $ubud = collect(app(CatalogueReader::class)->allDestinations())->firstWhere('slug', 'ubud');
    $date = CarbonImmutable::today()->addDays(30)->toDateString();

    $day = app(ConditionsReader::class)->forDestination($ubud, [$date])[$date];

    expect($day->risk?->value)->toBe('high')
        ->and($day->flags[0]->source)->toBe('advisory')
        ->and($day->flags[0]->title)->toStartWith('DEMO:');
});

describe('HazardPoller', function (): void {
    function floodEvent(string $id, string $level, float $lat, float $lng): HazardEvent
    {
        return new HazardEvent('gdacs', $id, 'flood', AlertLevel::from($level), 'Flood in Japan', $lat, $lng, 100,
            CarbonImmutable::now()->subDay(), null, 'https://www.gdacs.org/report.aspx?eventid=2&eventtype=FL');
    }

    it('upserts alerts, announces new or changed ones near watched destinations, and records the sync', function (): void {
        Event::fake([HazardAlertChanged::class]);
        // Planning watches saved plans only; this test watches every destination.
        app()->instance(WatchedDestinations::class, new AllDestinations(app(CatalogueReader::class)));
        $this->hazards->events = [floodEvent('FL-1', 'orange', 35.0, 135.8), floodEvent('FL-2', 'green', 51.5, -0.1)];

        expect(app(HazardPoller::class)->poll())->toBe(['stored' => 1, 'changed' => 1, 'failed' => false])
            ->and(HazardAlert::query()->count())->toBe(1)
            ->and(ConditionSync::for(ConditionSync::HAZARDS)?->succeeded_at)->not->toBeNull();
        Event::assertDispatchedTimes(HazardAlertChanged::class, 1);

        // Same again: nothing changed, nothing announced.
        app(HazardPoller::class)->poll();
        Event::assertDispatchedTimes(HazardAlertChanged::class, 1);

        // Level goes up: announced again, row updated in place.
        $this->hazards->events = [floodEvent('FL-1', 'red', 35.0, 135.8)];
        app(HazardPoller::class)->poll();
        Event::assertDispatchedTimes(HazardAlertChanged::class, 2);
        expect(HazardAlert::query()->sole()->level)->toBe(AlertLevel::Red);
    });

    it('records a failure and keeps the stored alerts when the feed is down', function (): void {
        seedAlert('orange', 35.0, 135.8, CarbonImmutable::now()->subDay(), null);
        $this->hazards->failing = true;

        expect(app(HazardPoller::class)->poll()['failed'])->toBeTrue()
            ->and(HazardAlert::query()->count())->toBe(1)
            ->and(ConditionSync::for(ConditionSync::HAZARDS)?->isFailing())->toBeTrue();
    });

    it('closes ongoing alerts the feed stopped reporting', function (): void {
        $alert = seedAlert('orange', 35.0, 135.8, CarbonImmutable::now()->subDays(5), null);
        $alert->forceFill(['fetched_at' => CarbonImmutable::now()->subDays(3)])->save();

        app(HazardPoller::class)->poll();

        expect($alert->fresh()?->ends_at)->not->toBeNull();
    });
});

describe('GET /v1/conditions', function (): void {
    it('returns weather, risk and flags per destination and day, with asOf on every block', function (): void {
        ConditionSync::recordSuccess(ConditionSync::HAZARDS);
        app(WeatherRefresher::class)->refresh(app(CatalogueReader::class)->allDestinations());
        $from = CarbonImmutable::now('Asia/Tokyo')->addDay()->toDateString();
        $to = CarbonImmutable::now('Asia/Tokyo')->addDays(3)->toDateString();

        $response = $this->getJson("/v1/conditions?region=JP&from={$from}&to={$to}", bearer(issueToken(['catalogue:read'])))
            ->assertOk()
            ->assertJsonPath('data.region', 'JP')
            ->assertJsonCount(6, 'data.destinations')
            ->assertJsonCount(3, 'data.destinations.0.days');

        expect($response->json('data.sources.weather.asOf'))->toMatch('/Z$/')
            ->and($response->json('data.sources.hazards.stale'))->toBeFalse()
            ->and($response->json('data.notice'))->toContain('Check official advisories')
            ->and($response->json('data.destinations.0.days.0.weather.asOf'))->toMatch('/Z$/')
            ->and($response->json('data.destinations.0.days.0.riskLevel'))->toBe('low');
    });

    it('validates the range and requires catalogue:read', function (): void {
        $from = CarbonImmutable::today()->toDateString();
        $this->getJson("/v1/conditions?region=JP&from={$from}&to=".CarbonImmutable::today()->addDays(16)->toDateString(), bearer(issueToken()))
            ->assertStatus(422)->assertJsonPath('errors.to.0', 'The range may cover at most 16 days.');
        $this->getJson("/v1/conditions?region=XX&from={$from}&to={$from}", bearer(issueToken()))->assertStatus(422);
        app('auth')->forgetGuards();
        $this->getJson("/v1/conditions?region=JP&from={$from}&to={$from}")->assertUnauthorized();
        $this->getJson("/v1/conditions?region=JP&from={$from}&to={$from}", bearer(issueToken(['plans:read'])))->assertForbidden();
    });
});
