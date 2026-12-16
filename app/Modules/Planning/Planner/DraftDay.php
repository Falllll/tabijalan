<?php

declare(strict_types=1);

namespace App\Modules\Planning\Planner;

use App\Modules\Catalogue\Contracts\DestinationData;
use App\Modules\Conditions\Contracts\DayConditions;
use Carbon\CarbonImmutable;

final readonly class DraftDay
{
    /** @param  list<DraftItem>  $items */
    public function __construct(
        public int $dayNumber,
        public CarbonImmutable $date,
        public DestinationData $destination,
        public string $summary,
        public array $items,
        /** null only when the planner was not asked for conditions */
        public ?DayConditions $conditions = null,
    ) {}
}
