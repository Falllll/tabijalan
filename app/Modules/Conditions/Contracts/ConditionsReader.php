<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

use App\Modules\Catalogue\Contracts\DestinationData;

/**
 * Stored weather, hazard alerts and advisories turned into per-day risk. It reads only what the
 * ingestion jobs stored, so a feed outage never fails a request: missing data becomes
 * "not assessed" (risk null) with a conditions_unavailable flag.
 */
interface ConditionsReader
{
    /**
     * @param  list<string>  $dates  local dates (Y-m-d) in the destination's time zone
     * @return array<string, DayConditions> keyed by date
     */
    public function forDestination(DestinationData $destination, array $dates): array;

    /** True when the hazard feed has answered at least once, so "no alerts" means something. */
    public function hazardsAssessed(): bool;
}
