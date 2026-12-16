<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Providers;

use App\Modules\Conditions\Contracts\ConditionsUnavailable;
use App\Modules\Conditions\Contracts\DailyForecast;
use App\Modules\Conditions\Contracts\WeatherLocation;
use App\Modules\Conditions\Contracts\WeatherProvider;
use App\Shared\JsonFields;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Open-Meteo daily forecast (https://open-meteo.com/en/docs). Several locations go in one call as
 * comma-separated latitude/longitude/timezone lists; the answer is then a JSON list in the same
 * order (one location answers with a single object). Checked against the live API: each location
 * gets its own time zone, so daily values are local calendar days at every destination.
 */
final readonly class OpenMeteoWeatherProvider implements WeatherProvider
{
    /** Locations per request; Open-Meteo counts each location as one call against the daily cap. */
    private const int BATCH = 50;

    private const string DAILY = 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max';

    public function __construct(
        private string $baseUrl,
        private string $userAgent,
        /** Optional CA bundle path (HTTP_CA_BUNDLE); null = PHP's default trust store. */
        private ?string $caBundle = null,
    ) {}

    public function forecast(array $locations, int $days): array
    {
        $days = max(1, min(self::MAX_FORECAST_DAYS, $days));
        $forecasts = [];

        foreach (array_chunk($locations, self::BATCH) as $batch) {
            $forecasts += $this->batch($batch, $days);
        }

        return $forecasts;
    }

    /**
     * @param  list<WeatherLocation>  $locations
     * @return array<string, list<DailyForecast>>
     */
    private function batch(array $locations, int $days): array
    {
        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withUserAgent($this->userAgent)
                ->when($this->caBundle !== null, fn ($request) => $request->withOptions(['verify' => $this->caBundle]))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->retry([500, 2000])
                ->get('forecast', [
                    'latitude' => implode(',', array_map(fn (WeatherLocation $l): string => self::coordinate($l->latitude), $locations)),
                    'longitude' => implode(',', array_map(fn (WeatherLocation $l): string => self::coordinate($l->longitude), $locations)),
                    'timezone' => implode(',', array_map(fn (WeatherLocation $l): string => $l->timezone, $locations)),
                    'daily' => self::DAILY,
                    'forecast_days' => $days,
                ]);
        } catch (ConnectionException|RequestException $exception) {
            throw new ConditionsUnavailable('Open-Meteo did not answer: '.$exception->getMessage(), previous: $exception);
        }

        $body = $response->json();
        if (! is_array($body)) {
            throw new ConditionsUnavailable('Open-Meteo answered with an unreadable body.');
        }

        $results = array_is_list($body) ? $body : [$body];
        if (count($results) !== count($locations)) {
            throw new ConditionsUnavailable('Open-Meteo answered for '.count($results).' locations, expected '.count($locations).'.');
        }

        $forecasts = [];
        foreach ($locations as $index => $location) {
            $forecasts[$location->key] = self::days($results[$index]);
        }

        return $forecasts;
    }

    /** @return list<DailyForecast> */
    private static function days(mixed $result): array
    {
        $dates = JsonFields::list($result, 'daily.time');
        $days = [];

        foreach ($dates as $i => $date) {
            if (! is_string($date)) {
                continue;
            }

            $days[] = new DailyForecast(
                date: $date,
                tempMaxC: JsonFields::float($result, "daily.temperature_2m_max.{$i}"),
                tempMinC: JsonFields::float($result, "daily.temperature_2m_min.{$i}"),
                precipitationProbability: JsonFields::int($result, "daily.precipitation_probability_max.{$i}"),
                weatherCode: JsonFields::int($result, "daily.weather_code.{$i}"),
            );
        }

        return $days;
    }

    private static function coordinate(float $value): string
    {
        return number_format($value, 4, '.', '');
    }
}
