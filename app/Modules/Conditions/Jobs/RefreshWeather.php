<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Jobs;

use App\Modules\Catalogue\Contracts\CatalogueReader;
use App\Modules\Catalogue\Contracts\DestinationData;
use App\Modules\Conditions\Contracts\WatchedDestinations;
use App\Modules\Conditions\Contracts\WeatherProvider;
use App\Modules\Conditions\Services\WeatherRefresher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Every 3 hours: 16-day forecasts for the destinations of monitored trips in the forecast window.
 */
final class RefreshWeather implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function handle(WeatherRefresher $refresher, CatalogueReader $catalogue, WatchedDestinations $watched): void
    {
        $ids = array_flip($watched->startingWithin(WeatherProvider::MAX_FORECAST_DAYS));

        $refresher->refresh(array_values(array_filter(
            $catalogue->allDestinations(),
            fn (DestinationData $destination): bool => isset($ids[$destination->id]),
        )));
    }
}
