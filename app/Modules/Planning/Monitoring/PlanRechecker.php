<?php

declare(strict_types=1);

namespace App\Modules\Planning\Monitoring;

use App\Modules\Agencies\Models\Agency;
use App\Modules\Agencies\Tenancy\AgencyScope;
use App\Modules\Catalogue\Contracts\CatalogueReader;
use App\Modules\Catalogue\Contracts\DestinationData;
use App\Modules\Conditions\Contracts\ConditionsReader;
use App\Modules\Conditions\Contracts\RiskLevel;
use App\Modules\Planning\Enums\PlanStatus;
use App\Modules\Planning\Models\Plan;
use App\Modules\Planning\Services\PlanService;
use App\Shared\Events\PlanPriceChanged;
use App\Shared\Events\PlanRiskChanged;
use App\Shared\Http\MoneyJson;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Monitors saved plans that have not started (all agencies: runs outside a request, so it opts out
 * of AgencyScope explicitly and works plan by plan with each plan's own agency).
 *
 *  - Risk: each stored day is re-assessed for its own destination and date; when an assessed day
 *    changes level (low/medium/high, both sides known) the day is updated and plan.risk_changed is raised.
 *  - Price: the stored request is quoted again; a move of more than 5% against the last notified price
 *    (the selling price at save time at first) raises plan.price_changed. The quote itself is not
 *    changed: the agency decides to reprice.
 */
final readonly class PlanRechecker
{
    public const int PRICE_THRESHOLD_BPS = 500;

    public function __construct(
        private ConditionsReader $conditions,
        private CatalogueReader $catalogue,
        private PlanService $plans,
    ) {}

    /**
     * @param  list<string>  $destinationIds  only plans visiting these (empty = every saved plan)
     * @return array{plans: int, riskChanged: int, priceChanged: int}
     */
    public function recheck(array $destinationIds = []): array
    {
        $destinations = [];
        foreach ($this->catalogue->allDestinations() as $destination) {
            $destinations[$destination->id] = $destination;
        }

        $plans = Plan::query()
            ->withoutGlobalScope(AgencyScope::class)
            ->where('status', PlanStatus::Saved)
            ->whereDate('start_date', '>', CarbonImmutable::today()->toDateString())
            ->when($destinationIds !== [], fn (Builder $q) => $q->whereHas('days', fn (Builder $d) => $d->whereIn('destination_id', $destinationIds)))
            ->with('days')
            ->orderBy('id')
            ->get();

        $risk = 0;
        $price = 0;
        foreach ($plans as $plan) {
            $agency = Agency::query()->find($plan->agency_id);
            if (! $agency instanceof Agency) {
                continue;
            }

            $risk += $this->recheckRisk($plan, $destinations) ? 1 : 0;
            $price += $this->recheckPrice($plan, $agency) ? 1 : 0;
            $plan->forceFill(['last_checked_at' => CarbonImmutable::now()])->save();
        }

        return ['plans' => $plans->count(), 'riskChanged' => $risk, 'priceChanged' => $price];
    }

    /** @param  array<string, DestinationData>  $destinations */
    private function recheckRisk(Plan $plan, array $destinations): bool
    {
        $changes = [];
        $planRisk = null;
        $assessed = true;

        foreach ($plan->days as $day) {
            $destination = $destinations[$day->destination_id] ?? null;
            if ($destination === null) {
                $assessed = false;

                continue;
            }

            $date = $day->date->toDateString();
            $now = $this->conditions->forDestination($destination, [$date])[$date] ?? null;
            $previous = $day->risk_level;
            $current = $now?->risk?->value;

            if ($previous !== null && $current !== null && $previous !== $current) {
                $changes[] = [
                    'dayNumber' => $day->day_number,
                    'date' => $date,
                    'destination' => ['slug' => $day->destination_slug, 'name' => $day->destination_name],
                    'previousRiskLevel' => $previous,
                    'riskLevel' => $current,
                    'flags' => $now->flagsArray(),
                ];
            }

            if ($now !== null) {
                $day->forceFill(['risk_level' => $current, 'flags' => $now->flagsArray(), 'weather' => $now->weather?->toArray()])->save();
            }

            $assessed = $assessed && $current !== null;
            $planRisk = RiskLevel::highest($planRisk, $current === null ? null : RiskLevel::from($current));
        }

        $previousPlanRisk = $plan->risk_level;
        $plan->forceFill(['risk_level' => $assessed ? $planRisk?->value : null])->save();

        if ($changes === []) {
            return false;
        }

        PlanRiskChanged::dispatch($plan->agency_id, [
            'planId' => $plan->id,
            'externalRef' => $plan->external_ref,
            'previousRiskLevel' => $previousPlanRisk,
            'riskLevel' => $plan->risk_level,
            'days' => $changes,
            'notice' => 'Informational only. Check official advisories before travel.',
        ]);

        return true;
    }

    private function recheckPrice(Plan $plan, Agency $agency): bool
    {
        $baseline = $plan->monitored_price_minor ?? $plan->selling_price_minor;
        $current = $this->plans->requote($plan, $agency)->sellingPrice->amount;

        if ($baseline <= 0 || abs($current - $baseline) * 10000 <= $baseline * self::PRICE_THRESHOLD_BPS) {
            return false;
        }

        $plan->forceFill(['monitored_price_minor' => $current])->save();

        PlanPriceChanged::dispatch($plan->agency_id, [
            'planId' => $plan->id,
            'externalRef' => $plan->external_ref,
            'previousSellingPrice' => MoneyJson::of($baseline, $plan->currency),
            'sellingPrice' => MoneyJson::of($current, $plan->currency),
            'changePercent' => round(($current - $baseline) * 100 / $baseline, 2),
            'quotedSellingPrice' => MoneyJson::of($plan->selling_price_minor, $plan->currency),
            'action' => "POST /v1/plans/{$plan->id}/reprice updates the quote.",
        ]);

        return true;
    }
}
