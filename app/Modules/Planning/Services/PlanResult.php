<?php

declare(strict_types=1);

namespace App\Modules\Planning\Services;

use App\Modules\Planning\Models\Plan;

final readonly class PlanResult
{
    public function __construct(
        public Plan $plan,
        /** true when an earlier request with the same key and body created the plan */
        public bool $replayed,
    ) {}
}
