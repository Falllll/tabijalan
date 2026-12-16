<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

/**
 * Which destinations the scheduled jobs should keep fresh. Conditions binds "every destination";
 * the Planning module rebinds it to the destinations of saved plans (it may see this contract,
 * Conditions may not see Planning).
 */
interface WatchedDestinations
{
    /**
     * Destination ids with a monitored trip overlapping the next $days days.
     *
     * @return list<string>
     */
    public function startingWithin(int $days): array;

    /**
     * Destination ids of every monitored trip that has not ended yet.
     *
     * @return list<string>
     */
    public function upcoming(): array;
}
