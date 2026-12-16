<?php

declare(strict_types=1);

namespace App\Modules\Planning\Planner;

use App\Modules\Catalogue\Contracts\AirportData;
use App\Modules\Catalogue\Contracts\DestinationData;
use App\Shared\GreatCircle;

/**
 * Which airport a trip uses to enter or leave a city. From abroad (origin in another region) it
 * must be an international airport: the city's own airport when it is one, otherwise the nearest
 * international airport in the region (Kyoto and Osaka: KIX, not the domestic-only ITM).
 * A domestic trip uses the city's own airport.
 */
final readonly class Gateways
{
    /** @var list<AirportData> */
    private array $international;

    /** @param  list<AirportData>  $regionAirports */
    public function __construct(private AirportData $origin, private string $regionCode, array $regionAirports)
    {
        $this->international = array_values(array_filter($regionAirports, fn (AirportData $a): bool => $a->isInternational));
    }

    public function fromAbroad(): bool
    {
        return $this->origin->regionCode !== $this->regionCode;
    }

    public function for(DestinationData $destination): AirportData
    {
        if (! $this->fromAbroad() || $destination->airport->isInternational || $this->international === []) {
            return $destination->airport;
        }

        $best = $this->international[0];
        foreach ($this->international as $airport) {
            if (self::km($destination, $airport) < self::km($destination, $best)) {
                $best = $airport;
            }
        }

        return $best;
    }

    private static function km(DestinationData $destination, AirportData $airport): float
    {
        return GreatCircle::distanceKm($destination->latitude, $destination->longitude, $airport->latitude, $airport->longitude);
    }
}
