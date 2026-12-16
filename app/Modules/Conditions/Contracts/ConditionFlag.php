<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

use Carbon\CarbonImmutable;

/**
 * One reason a day's risk is what it is. Informational only: "check official advisories".
 */
final readonly class ConditionFlag
{
    public const string TYPE_UNAVAILABLE = 'conditions_unavailable';

    public function __construct(
        /** earthquake, flood, protest, heavy_rain, thunderstorm, conditions_unavailable, ... */
        public string $type,
        public ?AlertLevel $level,
        public string $title,
        /** gdacs, advisory, open-meteo; null for conditions_unavailable */
        public ?string $source,
        public ?string $url,
        public ?float $distanceKm,
        public ?CarbonImmutable $asOf,
        public bool $stale = false,
        /** True for alerts and advisories, false for weather and availability notes. */
        public bool $isAlert = false,
    ) {}

    /** @return array{type: string, level: string|null, title: string, source: string|null, url: string|null, distanceKm: float|null, asOf: string|null, stale: bool} */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'level' => $this->level?->value,
            'title' => $this->title,
            'source' => $this->source,
            'url' => $this->url,
            'distanceKm' => $this->distanceKm === null ? null : round($this->distanceKm, 1),
            'asOf' => $this->asOf?->utc()->format('Y-m-d\TH:i:s\Z'),
            'stale' => $this->stale,
        ];
    }
}
