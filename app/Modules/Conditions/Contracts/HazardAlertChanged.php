<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A new or changed hazard alert lies near at least one watched destination.
 * Dispatched by the GDACS poll; Planning rechecks the saved plans that visit those destinations.
 */
final class HazardAlertChanged
{
    use Dispatchable;

    /**
     * @param  list<string>  $alertIds
     * @param  list<string>  $destinationIds
     */
    public function __construct(
        public readonly array $alertIds,
        public readonly array $destinationIds,
    ) {}
}
