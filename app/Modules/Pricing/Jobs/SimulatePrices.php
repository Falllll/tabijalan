<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Jobs;

use App\Modules\Pricing\Simulation\PriceSimulator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Hourly: one new simulated price point per active route and travel date. */
final class SimulatePrices implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function handle(PriceSimulator $simulator): void
    {
        $simulator->tick(CarbonImmutable::now());
    }
}
