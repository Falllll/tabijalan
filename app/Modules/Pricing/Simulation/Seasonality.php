<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Simulation;

use DateTimeInterface;

/**
 * Approximate peak-season price multipliers in basis points (10000 = no change).
 * Rough demo estimates, not real fare data.
 */
final class Seasonality
{
    /**
     * [region, from (month*100+day), to (inclusive), multiplier bps, label]. Ranges may wrap the year end.
     *
     * @var list<array{0: string, 1: int, 2: int, 3: int, 4: string}>
     */
    private const array PEAKS = [
        ['JP', 320, 410, 13000, 'cherry blossom'],
        ['JP', 429, 505, 14000, 'Golden Week'],
        ['JP', 810, 820, 13000, 'Obon'],
        ['JP', 1228, 104, 13500, 'New Year'],
        ['ID', 615, 720, 12000, 'school holidays'],
        ['ID', 1201, 1231, 12000, 'year-end holidays'],
    ];

    public function multiplierBps(string $regionCode, DateTimeInterface $date): int
    {
        $monthDay = (int) $date->format('n') * 100 + (int) $date->format('j');
        $multiplier = 10000;

        foreach (self::PEAKS as [$region, $from, $to, $bps]) {
            $inRange = $from <= $to
                ? $monthDay >= $from && $monthDay <= $to
                : $monthDay >= $from || $monthDay <= $to;

            if ($region === $regionCode && $inRange) {
                $multiplier = max($multiplier, $bps);
            }
        }

        return $multiplier;
    }
}
