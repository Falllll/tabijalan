<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Fakes;

use App\Modules\Conditions\Contracts\ConditionsUnavailable;
use App\Modules\Conditions\Contracts\DailyForecast;
use App\Modules\Conditions\Contracts\WeatherProvider;
use Carbon\CarbonImmutable;

/**
 * Offline weather for tests and CONDITIONS_FAKE=true: mild, dry days unless a test sets
 * overrides, and a switch to simulate an outage.
 */
final class FakeWeatherProvider implements WeatherProvider
{
    public bool $failing = false;

    public int $calls = 0;

    /** @var array<string, array<string, DailyForecast>> location key => date => forecast */
    private array $overrides = [];

    public function set(string $locationKey, DailyForecast $forecast): void
    {
        $this->overrides[$locationKey][$forecast->date] = $forecast;
    }

    public function forecast(array $locations, int $days): array
    {
        $this->calls++;

        if ($this->failing) {
            throw new ConditionsUnavailable('Fake weather outage.');
        }

        $days = max(1, min(self::MAX_FORECAST_DAYS, $days));
        $forecasts = [];

        foreach ($locations as $location) {
            $today = CarbonImmutable::now($location->timezone)->startOfDay();
            $forecasts[$location->key] = [];

            for ($i = 0; $i < $days; $i++) {
                $date = $today->addDays($i)->toDateString();
                $forecasts[$location->key][] = $this->overrides[$location->key][$date]
                    ?? new DailyForecast($date, 22.0, 14.0, 10, 1);
            }
        }

        return $forecasts;
    }
}
