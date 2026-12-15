<?php

declare(strict_types=1);

namespace App\Modules\Pricing;

use App\Modules\Pricing\Contracts\FxConverter;
use App\Modules\Pricing\Contracts\PriceProvider;
use App\Modules\Pricing\Simulation\DatabaseFxConverter;
use App\Modules\Pricing\Simulation\DummyPriceProvider;
use Illuminate\Support\ServiceProvider;

final class PricingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PriceProvider::class, DummyPriceProvider::class);
        // Scoped: the in-memory rate cache lives for one request or job, never across them.
        $this->app->scoped(FxConverter::class, DatabaseFxConverter::class);
    }
}
