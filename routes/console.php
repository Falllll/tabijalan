<?php

declare(strict_types=1);

use App\Modules\Agencies\Jobs\PruneUsage;
use App\Modules\Conditions\Jobs\PollGdacs;
use App\Modules\Conditions\Jobs\RefreshWeather;
use App\Modules\Planning\Monitoring\RecheckSavedPlans;
use App\Modules\Pricing\Jobs\SimulatePrices;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Run with `php artisan schedule:work` (and `php artisan queue:work` for the queued jobs).
Schedule::job(new RefreshWeather)->everyThreeHours()->name('conditions:refresh-weather')->withoutOverlapping();
Schedule::job(new PollGdacs)->everyThirtyMinutes()->name('conditions:poll-gdacs')->withoutOverlapping();
Schedule::job(new SimulatePrices)->hourly()->name('prices:simulate-hourly')->withoutOverlapping();
Schedule::job(new RecheckSavedPlans)->dailyAt('03:00')->name('plans:recheck-saved')->withoutOverlapping();
Schedule::job(new PruneUsage)->dailyAt('02:30')->name('usage:prune')->withoutOverlapping();
// Weekly, small batch: keeps cover photos fresh within the Unsplash demo limit. Does nothing without a key.
Schedule::command('photos:refresh --limit=20')->weekly()->name('photos:refresh')->withoutOverlapping();
