<?php

declare(strict_types=1);

namespace App\Modules\Conditions;

use App\Modules\Conditions\Console\RefreshConditionsCommand;
use App\Modules\Conditions\Contracts\AdvisoryProvider;
use App\Modules\Conditions\Contracts\ConditionsReader;
use App\Modules\Conditions\Contracts\HazardProvider;
use App\Modules\Conditions\Contracts\WatchedDestinations;
use App\Modules\Conditions\Contracts\WeatherProvider;
use App\Modules\Conditions\Fakes\FakeHazardProvider;
use App\Modules\Conditions\Fakes\FakeWeatherProvider;
use App\Modules\Conditions\Providers\GdacsHazardProvider;
use App\Modules\Conditions\Providers\OpenMeteoWeatherProvider;
use App\Modules\Conditions\Providers\SeededAdvisoryProvider;
use App\Modules\Conditions\Services\AllDestinations;
use App\Modules\Conditions\Services\StoredConditionsReader;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class ConditionsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $fake = (bool) config('conditions.fake');

        $this->app->singleton(WeatherProvider::class, fn (): WeatherProvider => $fake
            ? new FakeWeatherProvider
            : new OpenMeteoWeatherProvider(self::string('services.open_meteo.base_url'), self::string('services.outbound.user_agent'), self::caBundle()));

        $this->app->singleton(HazardProvider::class, fn (): HazardProvider => $fake
            ? new FakeHazardProvider
            : new GdacsHazardProvider(self::string('services.gdacs.base_url'), self::string('services.outbound.user_agent'), self::caBundle()));

        $this->app->singleton(AdvisoryProvider::class, SeededAdvisoryProvider::class);
        $this->app->singleton(ConditionsReader::class, StoredConditionsReader::class);
        // Planning rebinds this to the destinations of saved plans.
        $this->app->singletonIf(WatchedDestinations::class, AllDestinations::class);
    }

    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            Route::middleware('api')->prefix('v1')->group(__DIR__.'/routes.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([RefreshConditionsCommand::class]);
        }
    }

    private static function caBundle(): ?string
    {
        $path = self::string('services.outbound.ca_bundle');

        return $path === '' ? null : $path;
    }

    private static function string(string $key): string
    {
        $value = config($key);

        return is_string($value) ? $value : '';
    }
}
