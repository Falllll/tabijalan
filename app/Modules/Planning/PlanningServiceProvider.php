<?php

declare(strict_types=1);

namespace App\Modules\Planning;

use App\Modules\Planning\Itinerary\ItineraryWriter;
use App\Modules\Planning\Itinerary\TemplateItineraryWriter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class PlanningServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ItineraryWriter::class, TemplateItineraryWriter::class);
    }

    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            Route::middleware('api')->prefix('v1')->group(__DIR__.'/routes.php');
        }
    }
}
