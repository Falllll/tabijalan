<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Simulation;

use App\Shared\Money;
use DateTimeInterface;

/**
 * The deterministic parts of the price simulation (no rand() anywhere):
 *  - step: ±3% per hour, seeded from SHA-256 of route key + travel date + hour bucket;
 *  - mean reversion: 10% of the distance back to 1.0 each hour, walk kept within 80%-125%;
 *  - days-to-departure curve: cheap far out, dearer close in.
 */
final class PriceWalk
{
    public const int NEUTRAL = 10000;

    private const int MAX_STEP_BPS = 300;

    private const int MIN_WALK = 8000;

    private const int MAX_WALK = 12500;

    public static function hourBucket(DateTimeInterface $at): int
    {
        return intdiv($at->getTimestamp(), 3600);
    }

    public static function step(string $routeKey, string $travelDate, int $hourBucket): int
    {
        $hash = (int) hexdec(substr(hash('sha256', "{$routeKey}|{$travelDate}|{$hourBucket}"), 0, 8));

        return $hash % (2 * self::MAX_STEP_BPS + 1) - self::MAX_STEP_BPS;
    }

    public static function next(int $walkBps, string $routeKey, string $travelDate, int $hourBucket): int
    {
        $reverted = $walkBps - Money::divideRoundHalfUp($walkBps - self::NEUTRAL, 10);
        $stepped = $reverted + Money::divideRoundHalfUp($reverted * self::step($routeKey, $travelDate, $hourBucket), 10000);

        return max(self::MIN_WALK, min(self::MAX_WALK, $stepped));
    }

    /** Price multiplier (bps) by days before departure. */
    public static function departureCurveBps(int $daysToDeparture): int
    {
        return match (true) {
            $daysToDeparture > 60 => 9500,
            $daysToDeparture > 30 => 10000,
            $daysToDeparture > 14 => 10500,
            $daysToDeparture > 7 => 11500,
            default => 13000,
        };
    }

    public static function price(int $baseMinor, int $walkBps, int $daysToDeparture): int
    {
        return Money::divideRoundHalfUp(
            Money::divideRoundHalfUp($baseMinor * self::departureCurveBps($daysToDeparture), 10000) * $walkBps,
            10000,
        );
    }
}
