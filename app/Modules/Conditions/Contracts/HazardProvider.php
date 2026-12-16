<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

use Carbon\CarbonImmutable;

interface HazardProvider
{
    /**
     * Events between two dates (UTC) whose point lies in at least one of the boxes.
     *
     * @param  list<BoundingBox>  $boxes
     * @return list<HazardEvent>
     *
     * @throws ConditionsUnavailable
     */
    public function events(CarbonImmutable $from, CarbonImmutable $to, array $boxes): array;
}
