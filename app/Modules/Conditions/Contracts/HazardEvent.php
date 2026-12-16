<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

use Carbon\CarbonImmutable;

final readonly class HazardEvent
{
    public function __construct(
        public string $source,
        public string $externalId,
        /** earthquake, tropical_cyclone, flood, volcano, drought, wildfire */
        public string $type,
        public AlertLevel $level,
        public string $title,
        public float $latitude,
        public float $longitude,
        public int $affectedRadiusKm,
        public CarbonImmutable $startsAt,
        /** null = still ongoing */
        public ?CarbonImmutable $endsAt,
        public ?string $url,
    ) {}
}
