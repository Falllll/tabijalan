<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Console;

use App\Modules\Pricing\Models\PricePoint;
use App\Modules\Pricing\Simulation\PriceSimulator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

final class SimulatePricesCommand extends Command
{
    protected $signature = 'prices:simulate {--hours=24 : How many past hours to fill, ending now}';

    protected $description = 'Backfill simulated price points for every active route (demo)';

    public function handle(PriceSimulator $simulator): int
    {
        $hours = filter_var($this->option('hours'), FILTER_VALIDATE_INT);
        if (! is_int($hours) || $hours < 1 || $hours > 24 * 31) {
            $this->components->error('--hours must be a whole number between 1 and 744.');

            return self::FAILURE;
        }

        $appended = $simulator->backfill($hours, CarbonImmutable::now());

        $this->components->twoColumnDetail('Points appended', (string) $appended);
        $this->components->twoColumnDetail('price_points rows', (string) PricePoint::query()->count());

        return self::SUCCESS;
    }
}
