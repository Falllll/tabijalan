<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Contracts;

use App\Shared\Currency;
use App\Shared\PriceTier;

/**
 * Read-only view of a destination for other modules.
 */
final readonly class DestinationData
{
    /**
     * @param  list<Tag>  $tags
     * @param  list<int>  $bestMonths
     * @param  array<string, int>  $dailyCostMinor  PriceTier value => per person per day, region currency
     * @param  list<AttractionData>  $attractions
     * @param  array<int, int>  $rainyDaysByMonth  month 1-12 => long-term average rainy days (climate normals)
     */
    public function __construct(
        public string $id,
        public string $slug,
        public string $name,
        public string $regionCode,
        public Currency $currency,
        public string $timezone,
        public float $latitude,
        public float $longitude,
        public AirportData $airport,
        public array $tags,
        public array $bestMonths,
        public array $dailyCostMinor,
        public array $attractions,
        public array $rainyDaysByMonth = [],
        /** Ground-connected area; moving to another zone is a domestic flight. */
        public ?string $transportZone = null,
    ) {}

    /** Ground transport reaches the other destination (same zone); otherwise it takes a flight. */
    public function isGroundConnectedTo(self $other): bool
    {
        return $this->transportZone !== null && $this->transportZone === $other->transportZone;
    }

    public function dailyCost(PriceTier $tier): int
    {
        return $this->dailyCostMinor[$tier->value] ?? 0;
    }

    public function hasTag(Tag $tag): bool
    {
        return in_array($tag, $this->tags, true);
    }
}
