<?php

declare(strict_types=1);

namespace App\Modules\Planning\Monitoring;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Daily for every saved plan, and on HazardAlertChanged for the plans visiting those destinations. */
final class RecheckSavedPlans implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** @param  list<string>  $destinationIds */
    public function __construct(public readonly array $destinationIds = []) {}

    public function handle(PlanRechecker $rechecker): void
    {
        $rechecker->recheck($this->destinationIds);
    }
}
