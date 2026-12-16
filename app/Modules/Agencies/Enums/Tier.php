<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Enums;

enum Tier: string
{
    case Free = 'free';
    case Pro = 'pro';

    public function requestsPerMinute(): int
    {
        return match ($this) {
            self::Free => 60,
            self::Pro => 600,
        };
    }

    /** POST /v1/plans per calendar month (UTC); null = unlimited. */
    public function monthlyPlanQuota(): ?int
    {
        return match ($this) {
            self::Free => 500,
            self::Pro => null,
        };
    }
}
