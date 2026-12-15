<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * Great-circle distance with the haversine formula. Used by Pricing (distance-based fares)
 * and Planning (route order), so it lives in Shared instead of either module.
 */
final class GreatCircle
{
    /** Mean Earth radius (IUGG), kilometres. */
    public const float EARTH_RADIUS_KM = 6371.0088;

    public static function distanceKm(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): float
    {
        $phi1 = deg2rad($fromLatitude);
        $phi2 = deg2rad($toLatitude);
        $deltaPhi = deg2rad($toLatitude - $fromLatitude);
        $deltaLambda = deg2rad($toLongitude - $fromLongitude);

        $a = sin($deltaPhi / 2) ** 2 + cos($phi1) * cos($phi2) * sin($deltaLambda / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(min(1.0, sqrt($a)));
    }
}
