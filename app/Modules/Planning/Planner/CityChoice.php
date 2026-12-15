<?php

declare(strict_types=1);

namespace App\Modules\Planning\Planner;

use App\Modules\Catalogue\Contracts\DestinationData;

final readonly class CityChoice
{
    /** @param  list<string>  $reasons */
    public function __construct(
        public DestinationData $destination,
        public int $score,
        public int $days,
        public array $reasons,
    ) {}
}
