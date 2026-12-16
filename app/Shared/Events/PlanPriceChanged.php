<?php

declare(strict_types=1);

namespace App\Shared\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A saved plan's selling price moved by more than the threshold (5%) since the last notice.
 * Raised by Planning, delivered by Webhooks.
 */
final class PlanPriceChanged
{
    use Dispatchable;

    public const string NAME = 'plan.price_changed';

    /** @param  array<string, mixed>  $data  the webhook payload's "data" */
    public function __construct(
        public readonly string $agencyId,
        public readonly array $data,
    ) {}
}
