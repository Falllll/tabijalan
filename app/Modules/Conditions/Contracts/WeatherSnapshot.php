<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

use Carbon\CarbonImmutable;

/** A stored forecast for one destination and local date, as a plan day keeps it. */
final readonly class WeatherSnapshot
{
    /** Rainy-day threshold: on these days the planner prefers indoor attractions. */
    public const int RAINY_PROBABILITY = 60;

    public function __construct(
        public string $date,
        public ?float $tempMaxC,
        public ?float $tempMinC,
        public ?int $precipitationProbability,
        public ?int $weatherCode,
        public CarbonImmutable $asOf,
        public bool $stale,
        public string $source = 'open-meteo',
    ) {}

    public function isRainy(): bool
    {
        return ($this->precipitationProbability ?? 0) >= self::RAINY_PROBABILITY;
    }

    public function isThunderstorm(): bool
    {
        return $this->weatherCode !== null && $this->weatherCode >= 95 && $this->weatherCode <= 99;
    }

    /** @return array{date: string, tempMaxC: float|null, tempMinC: float|null, precipitationProbability: int|null, weatherCode: int|null, source: string, asOf: string, stale: bool} */
    public function toArray(): array
    {
        return [
            'date' => $this->date,
            'tempMaxC' => $this->tempMaxC,
            'tempMinC' => $this->tempMinC,
            'precipitationProbability' => $this->precipitationProbability,
            'weatherCode' => $this->weatherCode,
            'source' => $this->source,
            'asOf' => $this->asOf->utc()->format('Y-m-d\TH:i:s\Z'),
            'stale' => $this->stale,
        ];
    }
}
