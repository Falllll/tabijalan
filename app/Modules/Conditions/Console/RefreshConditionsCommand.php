<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Console;

use App\Modules\Catalogue\Contracts\CatalogueReader;
use App\Modules\Conditions\Models\HazardAlert;
use App\Modules\Conditions\Models\WeatherForecast;
use App\Modules\Conditions\Services\HazardPoller;
use App\Modules\Conditions\Services\WeatherRefresher;
use Illuminate\Console\Command;

/**
 * Runs the weather refresh (every destination) and the GDACS poll once, now. For demos and setup.
 */
final class RefreshConditionsCommand extends Command
{
    protected $signature = 'conditions:refresh';

    protected $description = 'Fetch weather for every destination and poll GDACS once';

    public function handle(WeatherRefresher $weather, HazardPoller $hazards, CatalogueReader $catalogue): int
    {
        $stored = $weather->refresh($catalogue->allDestinations());
        $this->components->twoColumnDetail('Weather rows stored', $stored === 0 ? '<fg=yellow>0 (feed unavailable?)</>' : (string) $stored);

        $poll = $hazards->poll();
        $this->components->twoColumnDetail('Hazard events in the region boxes', $poll['failed'] ? '<fg=yellow>feed unavailable</>' : (string) $poll['stored']);
        $this->components->twoColumnDetail('New or changed alerts', (string) $poll['changed']);

        $this->components->twoColumnDetail('weather_forecasts rows', (string) WeatherForecast::query()->count());
        $this->components->twoColumnDetail('hazard_alerts rows', (string) HazardAlert::query()->count());

        return $stored === 0 || $poll['failed'] ? self::FAILURE : self::SUCCESS;
    }
}
