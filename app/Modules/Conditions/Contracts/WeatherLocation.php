<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

final readonly class WeatherLocation
{
    public function __construct(
        /** The caller's key for this location (a destination id). */
        public string $key,
        public float $latitude,
        public float $longitude,
        /** IANA zone: daily values are local calendar days in this zone. */
        public string $timezone,
    ) {}
}
