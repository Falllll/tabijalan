<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

use Carbon\CarbonImmutable;

final readonly class AdvisoryData
{
    public function __construct(
        public string $id,
        public string $regionCode,
        /** Set when the advisory is about one destination. */
        public ?string $destinationId,
        /** protest, closure, ... */
        public string $type,
        public AlertLevel $level,
        public string $title,
        public ?float $latitude,
        public ?float $longitude,
        public int $radiusKm,
        public CarbonImmutable $startsAt,
        public ?CarbonImmutable $endsAt,
        public string $sourceNote,
        public CarbonImmutable $updatedAt,
    ) {}
}
