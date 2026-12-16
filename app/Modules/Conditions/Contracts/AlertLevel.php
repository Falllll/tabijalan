<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

/** GDACS colour levels, also used by seeded advisories. */
enum AlertLevel: string
{
    case Green = 'green';
    case Orange = 'orange';
    case Red = 'red';

    public function rank(): int
    {
        return match ($this) {
            self::Green => 0,
            self::Orange => 1,
            self::Red => 2,
        };
    }

    /** Day risk from alerts: any red nearby -> high, any orange -> medium, otherwise low. */
    public function risk(): RiskLevel
    {
        return match ($this) {
            self::Green => RiskLevel::Low,
            self::Orange => RiskLevel::Medium,
            self::Red => RiskLevel::High,
        };
    }
}
