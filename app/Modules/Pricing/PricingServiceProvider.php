<?php

declare(strict_types=1);

namespace App\Modules\Pricing;

use App\Modules\Pricing\Console\SimulatePricesCommand;
use App\Modules\Pricing\Contracts\FxConverter;
use App\Modules\Pricing\Contracts\PriceProvider;
use App\Modules\Pricing\Simulation\DatabaseFxConverter;
use App\Modules\Pricing\Simulation\DummyPriceProvider;
use App\Modules\Pricing\Simulation\PriceHistory;
use App\Modules\Pricing\Simulation\Seasonality;
use Illuminate\Support\ServiceProvider;

final class PricingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PriceProvider::class, fn (): PriceProvider => new DummyPriceProvider(new Seasonality, new PriceHistory));
        // Scoped: the in-memory rate cache lives for one request or job, never across them.
        $this->app->scoped(FxConverter::class, DatabaseFxConverter::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SimulatePricesCommand::class]);
        }
    }
}
