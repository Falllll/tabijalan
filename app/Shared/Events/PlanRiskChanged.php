<?php

declare(strict_types=1);

namespace App\Shared\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A saved plan's risk changed on at least one day. Raised by Planning, delivered by Webhooks
 * (it lives in Shared so neither module depends on the other).
 */
final class PlanRiskChanged
{
    use Dispatchable;

    public const string NAME = 'plan.risk_changed';

    /** @param  array<string, mixed>  $data  the webhook payload's "data" */
    public function __construct(
        public readonly string $agencyId,
        public readonly array $data,
    ) {}
}
