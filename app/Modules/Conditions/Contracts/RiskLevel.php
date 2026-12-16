<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

/**
 * Informational risk for a day or a plan. It summarises public alert feeds and demo advisories;
 * it never means "safe to travel".
 */
enum RiskLevel: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function rank(): int
    {
        return match ($this) {
            self::Low => 0,
            self::Medium => 1,
            self::High => 2,
        };
    }

    /** The higher of two levels; null (not assessed) wins over nothing. */
    public static function highest(?self $a, ?self $b): ?self
    {
        if ($a === null || $b === null) {
            return $a ?? $b;
        }

        return $a->rank() >= $b->rank() ? $a : $b;
    }
}
