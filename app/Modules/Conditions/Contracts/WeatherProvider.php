<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

interface WeatherProvider
{
    public const int MAX_FORECAST_DAYS = 16;

    /**
     * Daily forecasts for several locations, from today (local) for $days days.
     *
     * @param  list<WeatherLocation>  $locations
     * @return array<string, list<DailyForecast>> keyed by WeatherLocation::$key
     *
     * @throws ConditionsUnavailable
     */
    public function forecast(array $locations, int $days): array;
}
