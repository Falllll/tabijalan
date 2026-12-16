<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

use Carbon\CarbonImmutable;

interface AdvisoryProvider
{
    /**
     * Advisories in a region that are active at some point between two instants (UTC).
     *
     * @return list<AdvisoryData>
     */
    public function activeBetween(string $regionCode, CarbonImmutable $from, CarbonImmutable $to): array;
}
