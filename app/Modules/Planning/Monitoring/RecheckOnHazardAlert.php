<?php

declare(strict_types=1);

namespace App\Modules\Planning\Monitoring;

use App\Modules\Conditions\Contracts\HazardAlertChanged;

final class RecheckOnHazardAlert
{
    public function handle(HazardAlertChanged $event): void
    {
        RecheckSavedPlans::dispatch($event->destinationIds);
    }
}
