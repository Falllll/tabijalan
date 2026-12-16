<?php

declare(strict_types=1);

namespace App\Modules\Planning\Monitoring;

use App\Modules\Agencies\Tenancy\AgencyScope;
use App\Modules\Conditions\Contracts\WatchedDestinations;
use App\Modules\Planning\Enums\PlanStatus;
use App\Modules\Planning\Models\Plan;
use App\Modules\Planning\Models\PlanDay;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The Conditions jobs watch the destinations of saved plans that have not ended. Runs outside a
 * request, so it opts out of AgencyScope explicitly (all agencies, read-only ids).
 */
final class SavedPlanDestinations implements WatchedDestinations
{
    public function startingWithin(int $days): array
    {
        $today = CarbonImmutable::today();

        return $this->destinations(fn ($query) => $query->whereDate('start_date', '<=', $today->addDays($days)->toDateString()));
    }

    public function upcoming(): array
    {
        return $this->destinations(fn ($query) => $query);
    }

    /**
     * @param  callable(Builder<Plan>): mixed  $narrow
     * @return list<string>
     */
    private function destinations(callable $narrow): array
    {
        $plans = Plan::query()
            ->withoutGlobalScope(AgencyScope::class)
            ->where('status', PlanStatus::Saved)
            ->whereDate('end_date', '>=', CarbonImmutable::today()->toDateString())
            ->select('id');
        $narrow($plans);

        return array_values(array_filter(PlanDay::query()
            ->whereIn('plan_id', $plans)
            ->distinct()
            ->orderBy('destination_id')
            ->pluck('destination_id')
            ->all(), is_string(...)));
    }
}
