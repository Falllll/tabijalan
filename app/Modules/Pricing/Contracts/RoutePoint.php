<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts;

/**
 * A priced place: an airport (key = IATA code) or a destination (key = slug).
 * Pricing does not know the catalogue; callers map their own data to this.
 */
final readonly class RoutePoint
{
    public function __construct(
        public string $key,
        public string $regionCode,
        public float $latitude,
        public float $longitude,
    ) {}
}
