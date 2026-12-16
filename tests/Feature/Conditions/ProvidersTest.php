<?php

declare(strict_types=1);

use App\Modules\Conditions\Contracts\AlertLevel;
use App\Modules\Conditions\Contracts\BoundingBox;
use App\Modules\Conditions\Contracts\ConditionsUnavailable;
use App\Modules\Conditions\Contracts\WeatherLocation;
use App\Modules\Conditions\Providers\GdacsHazardProvider;
use App\Modules\Conditions\Providers\OpenMeteoWeatherProvider;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function apiFixture(string $path): string
{
    return (string) file_get_contents(base_path('tests/Fixtures/'.$path));
}

beforeEach(function (): void {
    Http::preventStrayRequests();
});

describe('OpenMeteoWeatherProvider', function (): void {
    it('reads a batched answer (a JSON list) in location order, with per-location time zones', function (): void {
        Http::fake(['api.open-meteo.com/*' => Http::response(apiFixture('open-meteo/forecast-two-locations.json'))]);

        $provider = new OpenMeteoWeatherProvider('https://api.open-meteo.com/v1', 'Tabijalan test');
        $forecasts = $provider->forecast([
            new WeatherLocation('kyoto', 35.0116, 135.7681, 'Asia/Tokyo'),
            new WeatherLocation('ubud', -8.5069, 115.2625, 'Asia/Makassar'),
        ], 3);

        expect(array_keys($forecasts))->toBe(['kyoto', 'ubud'])
            ->and($forecasts['kyoto'])->toHaveCount(3)
            ->and($forecasts['kyoto'][1]->date)->toBe('2026-12-17')
            ->and($forecasts['kyoto'][1]->precipitationProbability)->toBe(100)
            ->and($forecasts['kyoto'][1]->weatherCode)->toBe(63)
            ->and($forecasts['kyoto'][0]->tempMaxC)->toBe(12.5)
            // Ubud's local calendar is a day behind Kyoto's at fetch time: its own zone was used.
            ->and($forecasts['ubud'][0]->date)->toBe('2026-12-15')
            ->and($forecasts['ubud'][2]->weatherCode)->toBe(95);

        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $query['timezone'] === 'Asia/Tokyo,Asia/Makassar'
                && $query['daily'] === 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max'
                && $query['forecast_days'] === '3'
                && $query['latitude'] === '35.0116,-8.5069'
                && str_starts_with($request->header('User-Agent')[0] ?? '', 'Tabijalan');
        });
    });

    it('reads a single-location answer (one object)', function (): void {
        $single = json_decode(apiFixture('open-meteo/forecast-two-locations.json'), true)[0];
        Http::fake(['api.open-meteo.com/*' => Http::response($single)]);

        $forecasts = (new OpenMeteoWeatherProvider('https://api.open-meteo.com/v1', 'test'))
            ->forecast([new WeatherLocation('kyoto', 35.0, 135.7, 'Asia/Tokyo')], 30);

        expect($forecasts['kyoto'])->toHaveCount(3);
        // forecast_days is capped at 16.
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'forecast_days=16'));
    });

    it('turns server errors into ConditionsUnavailable after retrying', function (): void {
        Http::fake(['api.open-meteo.com/*' => Http::response(['error' => true, 'reason' => 'boom'], 500)]);

        expect(fn () => (new OpenMeteoWeatherProvider('https://api.open-meteo.com/v1', 'test'))
            ->forecast([new WeatherLocation('kyoto', 35.0, 135.7, 'Asia/Tokyo')], 3))
            ->toThrow(ConditionsUnavailable::class);

        Http::assertSentCount(3);
    });
});

describe('GdacsHazardProvider', function (): void {
    it('keeps only events inside the boxes and maps the real GeoJSON fields', function (): void {
        Http::fake(['www.gdacs.org/*' => Http::response(apiFixture('gdacs/events-page.json'))]);
        $japan = new BoundingBox(24.0, 122.0, 46.0, 146.0);

        $events = (new GdacsHazardProvider('https://www.gdacs.org/gdacsapi/api', 'test'))
            ->events(CarbonImmutable::parse('2026-11-15'), CarbonImmutable::parse('2026-12-15'), [$japan]);

        expect(array_map(fn ($e) => $e->externalId, $events))->toBe(['EQ-1582675', 'EQ-1582577']);

        $quake = $events[1];
        expect($quake->type)->toBe('earthquake')
            ->and($quake->level)->toBe(AlertLevel::Green)
            ->and($quake->title)->toBe('Earthquake in Japan')
            ->and($quake->latitude)->toBe(33.2576)
            ->and($quake->longitude)->toBe(140.8369)
            ->and($quake->startsAt->toIso8601ZuluString())->toBe('2026-12-14T08:56:37Z')
            ->and($quake->endsAt?->toIso8601ZuluString())->toBe('2026-12-17T08:56:37Z')
            ->and($quake->url)->toBe('https://www.gdacs.org/report.aspx?eventid=1582577&episodeid=1752461&eventtype=EQ');

        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $query['alertlevel'] === 'green;orange;red'
                && $query['eventlist'] === 'EQ;TC;FL;VO;DR;WF'
                && $query['fromdate'] === '2026-11-15'
                && $query['todate'] === '2026-12-15';
        });
        // Fewer than 100 features: one page is enough.
        Http::assertSentCount(1);
    });

    it('pages on while pages are full and stops at the 204 past the last page', function (): void {
        $page = json_decode(apiFixture('gdacs/events-page.json'), true);
        $feature = $page['features'][4];
        $full = $page;
        $full['features'] = [];
        for ($i = 0; $i < 100; $i++) {
            $copy = $feature;
            $copy['properties']['eventid'] = 9000000 + $i;
            $full['features'][] = $copy;
        }

        Http::fakeSequence('www.gdacs.org/*')->push($full)->push('', 204);

        $events = (new GdacsHazardProvider('https://www.gdacs.org/gdacsapi/api', 'test'))
            ->events(CarbonImmutable::parse('2026-11-15'), CarbonImmutable::parse('2026-12-15'), [new BoundingBox(24.0, 122.0, 46.0, 146.0)]);

        expect($events)->toHaveCount(100);
        Http::assertSentCount(2);
    });

    it('turns a body without features into ConditionsUnavailable', function (): void {
        Http::fake(['www.gdacs.org/*' => Http::response(['message' => 'nope'])]);

        expect(fn () => (new GdacsHazardProvider('https://www.gdacs.org/gdacsapi/api', 'test'))
            ->events(CarbonImmutable::now(), CarbonImmutable::now(), []))
            ->toThrow(ConditionsUnavailable::class);
    });
});
