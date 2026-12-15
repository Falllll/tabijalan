<?php

declare(strict_types=1);

namespace App\Modules\Planning\Enums;

enum Pace: string
{
    case Relaxed = 'relaxed';
    case Normal = 'normal';
    case Packed = 'packed';

    /**
     * ceil(days / daysPerCity) with relaxed = 3, normal = 2, packed = 1.5 days per city.
     */
    public function cityCount(int $days): int
    {
        return match ($this) {
            self::Relaxed => intdiv($days + 2, 3),
            self::Normal => intdiv($days + 1, 2),
            self::Packed => intdiv(2 * $days + 2, 3),
        };
    }

    public function attractionsPerDay(): int
    {
        return match ($this) {
            self::Relaxed => 2,
            self::Normal => 3,
            self::Packed => 4,
        };
    }
}
