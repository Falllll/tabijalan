<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Contracts;

final readonly class AirportData
{
    public function __construct(
        public string $code,
        public string $name,
        public string $regionCode,
        public float $latitude,
        public float $longitude,
    ) {}
}
