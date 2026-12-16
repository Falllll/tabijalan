<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Services;

use App\Modules\Catalogue\Contracts\DestinationData;
use App\Modules\Conditions\Contracts\ConditionsUnavailable;
use App\Modules\Conditions\Contracts\WeatherLocation;
use App\Modules\Conditions\Contracts\WeatherProvider;
use App\Modules\Conditions\Models\ConditionSync;
use App\Modules\Conditions\Models\WeatherForecast;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

/**
 * Fetches 16-day forecasts in one batched call and upserts them. On an outage the stored rows
 * are kept and marked stale: readers keep serving them with their old asOf.
 */
final readonly class WeatherRefresher
{
    public function __construct(private WeatherProvider $provider) {}

    /**
     * @param  list<DestinationData>  $destinations
     * @return int rows stored (0 on an outage)
     */
    public function refresh(array $destinations): int
    {
        if ($destinations === []) {
            return 0;
        }

        $locations = array_map(fn (DestinationData $d): WeatherLocation => new WeatherLocation($d->id, $d->latitude, $d->longitude, $d->timezone), $destinations);
        $ids = array_map(fn (DestinationData $d): string => $d->id, $destinations);

        try {
            $forecasts = $this->provider->forecast($locations, WeatherProvider::MAX_FORECAST_DAYS);
        } catch (ConditionsUnavailable $exception) {
            WeatherForecast::query()->whereIn('destination_id', $ids)->update(['stale' => true]);
            ConditionSync::recordFailure(ConditionSync::WEATHER, $exception->getMessage());
            Log::warning('Weather refresh failed; serving stored forecasts as stale.', ['error' => $exception->getMessage()]);

            return 0;
        }

        $now = CarbonImmutable::now()->utc();
        $rows = [];
        foreach ($forecasts as $destinationId => $days) {
            foreach ($days as $day) {
                $rows[] = [
                    'destination_id' => $destinationId,
                    'date' => $day->date,
                    'temp_max_c' => $day->tempMaxC,
                    'temp_min_c' => $day->tempMinC,
                    'precip_probability' => $day->precipitationProbability,
                    'weather_code' => $day->weatherCode,
                    'fetched_at' => $now,
                    'stale' => false,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            WeatherForecast::query()->upsert($chunk, ['destination_id', 'date'], ['temp_max_c', 'temp_min_c', 'precip_probability', 'weather_code', 'fetched_at', 'stale']);
        }

        // Past days are no use to a planner.
        WeatherForecast::query()->where('date', '<', $now->subDays(2)->toDateString())->delete();
        ConditionSync::recordSuccess(ConditionSync::WEATHER);

        return count($rows);
    }
}
