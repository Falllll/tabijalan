<?php

declare(strict_types=1);

use App\Shared\GreatCircle;

it('measures Tokyo to Osaka as about 397 km', function (): void {
    expect(GreatCircle::distanceKm(35.6762, 139.6503, 34.6937, 135.5023))
        ->toBeGreaterThan(392.0)
        ->toBeLessThan(402.0);
});

it('is zero for the same point and symmetric', function (): void {
    expect(GreatCircle::distanceKm(-8.5, 115.26, -8.5, 115.26))->toBe(0.0)
        ->and(GreatCircle::distanceKm(-6.2, 106.8, 35.6, 139.7))
        ->toEqualWithDelta(GreatCircle::distanceKm(35.6, 139.7, -6.2, 106.8), 1e-9);
});

it('handles the antimeridian and antipodes', function (): void {
    expect(GreatCircle::distanceKm(0, 179.5, 0, -179.5))->toEqualWithDelta(111.2, 0.5)
        ->and(GreatCircle::distanceKm(0, 0, 0, 180))->toEqualWithDelta(20015.1, 1.0);
});
