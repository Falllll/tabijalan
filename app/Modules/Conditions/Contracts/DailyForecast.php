<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

final readonly class DailyForecast
{
    public function __construct(
        /** Local date, Y-m-d. */
        public string $date,
        public ?float $tempMaxC,
        public ?float $tempMinC,
        /** 0-100 */
        public ?int $precipitationProbability,
        /** WMO weather code */
        public ?int $weatherCode,
    ) {}
}
