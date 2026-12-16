<?php

declare(strict_types=1);

namespace App\Modules\Planning;

use App\Modules\Conditions\Contracts\HazardAlertChanged;
use App\Modules\Conditions\Contracts\WatchedDestinations;
use App\Modules\Planning\Itinerary\ItineraryWriter;
use App\Modules\Planning\Itinerary\TemplateItineraryWriter;
use App\Modules\Planning\Monitoring\RecheckOnHazardAlert;
use App\Modules\Planning\Monitoring\SavedPlanDestinations;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class PlanningServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ItineraryWriter::class, TemplateItineraryWriter::class);
        // The Conditions jobs watch the destinations of saved plans (replaces "every destination").
        $this->app->singleton(WatchedDestinations::class, SavedPlanDestinations::class);
    }

    public function boot(): void
    {
        Event::listen(HazardAlertChanged::class, RecheckOnHazardAlert::class);

        if (! $this->app->routesAreCached()) {
            Route::middleware('api')->prefix('v1')->group(__DIR__.'/routes.php');
        }
    }
}
