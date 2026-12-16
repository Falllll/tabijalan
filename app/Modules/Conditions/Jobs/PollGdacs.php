<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Jobs;

use App\Modules\Conditions\Services\HazardPoller;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Every 30 minutes: GDACS alerts of the last 30 days for the regions' boxes, upserted.
 */
final class PollGdacs implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function handle(HazardPoller $poller): void
    {
        $poller->poll();
    }
}
