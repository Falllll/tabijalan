<?php

declare(strict_types=1);

namespace App\Modules\Planning\Services;

use App\Modules\Agencies\Models\Agency;
use App\Modules\Agencies\Tenancy\AgencyScope;
use App\Modules\Agencies\Usage\UsageReport;
use App\Modules\Planning\Enums\PlanStatus;
use App\Modules\Planning\Models\Plan;
use App\Modules\Planning\Models\PlanDay;
use App\Modules\Planning\Models\PlanItem;
use App\Modules\Planning\Models\PlanQuote;
use App\Modules\Planning\Planner\BudgetFitter;
use App\Modules\Planning\Planner\CityChoice;
use App\Modules\Planning\Planner\DraftPlan;
use App\Modules\Planning\Planner\PlanInput;
use App\Shared\Problems\ProblemException;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Creates plans idempotently:
 *  - same agency + key + body hash  -> the stored plan, replayed
 *  - same agency + key, other body  -> 422 idempotency-key-reused
 *  - two requests racing on one key -> the loser hits the unique index and replays the winner's plan
 * and reprices them (new quote with current prices, previous totals kept in plan_quotes).
 */
final readonly class PlanService
{
    public const int QUOTE_VALID_HOURS = 24;

    public function __construct(
        private BudgetFitter $planner,
        private ConnectionInterface $db,
    ) {}

    /** @param  array<string, mixed>  $request  the validated body, stored for reprice and hashed for idempotency */
    public function create(Agency $agency, string $idempotencyKey, array $request, PlanInput $input, ?string $externalRef): PlanResult
    {
        $hash = RequestHash::of($request);

        $existing = $this->findByKey($agency, $idempotencyKey);
        if ($existing !== null) {
            return $this->replay($existing, $hash);
        }

        $this->assertQuota($agency);
        $draft = $this->planner->plan($input);

        return $this->store($agency, $idempotencyKey, $request, $hash, $input, $externalRef, $draft);
    }

    /**
     * Saves plan, days and items in one transaction. Public so the race can be tested directly.
     *
     * @param  array<string, mixed>  $request
     */
    public function store(Agency $agency, string $idempotencyKey, array $request, string $hash, PlanInput $input, ?string $externalRef, DraftPlan $draft): PlanResult
    {
        try {
            $plan = $this->db->transaction(function () use ($agency, $idempotencyKey, $request, $hash, $input, $externalRef, $draft): Plan {
                $plan = new Plan;
                $plan->forceFill([
                    'agency_id' => $agency->id,
                    'idempotency_key' => $idempotencyKey,
                    'external_ref' => $externalRef,
                    'request' => $request,
                    'request_hash' => $hash,
                    'locale' => $input->locale,
                    'travellers' => $input->travellers,
                    'status' => PlanStatus::Quoted,
                ]);
                $this->fill($plan, $draft);
                $plan->save();
                $this->persistDays($plan, $draft);

                return $plan;
            });
        } catch (UniqueConstraintViolationException) {
            $winner = $this->findByKey($agency, $idempotencyKey)
                ?? throw new LogicException('Unique violation on (agency_id, idempotency_key) but no plan holds the key.');

            return $this->replay($winner, $hash);
        }

        return new PlanResult($plan, false);
    }

    /** The stored request planned again with today's prices, conditions and the agency's current markup. */
    public function requote(Plan $plan, Agency $agency, ?CarbonImmutable $startDate = null): DraftPlan
    {
        $input = PlanInput::fromStoredRequest($plan->request, $plan->locale, $agency->markup_bps);

        return $this->planner->plan($startDate === null ? $input : $input->withStartDate($startDate));
    }

    /**
     * Replaces a plan's days, items and totals with a new quote; the old totals go to plan_quotes.
     * Returns the diff between the two.
     *
     * @return array{previous: array{cost: int, sellingPrice: int, margin: int}, current: array{cost: int, sellingPrice: int, margin: int}, items: list<array{dayNumber: int, kind: string, title: string, previous: int|null, current: int|null, change: int}>}
     */
    public function reprice(Plan $plan, Agency $agency): array
    {
        if ($plan->start_date->lessThanOrEqualTo(CarbonImmutable::today())) {
            throw new ProblemException(409, 'plan-already-started', 'Plan already started.', 'A plan can only be repriced before its start date.');
        }

        $before = $plan->load('days.items');
        $oldItems = self::itemCosts($before);
        $old = ['cost' => $plan->cost_minor, 'sellingPrice' => $plan->selling_price_minor, 'margin' => $plan->margin_minor];

        $draft = $this->requote($plan, $agency);

        $this->db->transaction(function () use ($plan, $draft): void {
            (new PlanQuote)->forceFill([
                'plan_id' => $plan->id,
                'currency' => $plan->currency,
                'cost_minor' => $plan->cost_minor,
                'selling_price_minor' => $plan->selling_price_minor,
                'margin_minor' => $plan->margin_minor,
                'over_budget' => $plan->over_budget,
                'risk_level' => $plan->risk_level,
                'quoted_at' => $plan->updated_at ?? $plan->created_at ?? CarbonImmutable::now(),
                'quote_valid_until' => $plan->quote_valid_until,
                'replaced_at' => CarbonImmutable::now(),
            ])->save();

            PlanDay::query()->where('plan_id', $plan->id)->delete();
            $this->fill($plan, $draft);
            $plan->save();
            $this->persistDays($plan, $draft);
        });

        $plan->unsetRelation('days');
        $newItems = self::itemCosts($plan->load('days.items'));

        return [
            'previous' => $old,
            'current' => ['cost' => $plan->cost_minor, 'sellingPrice' => $plan->selling_price_minor, 'margin' => $plan->margin_minor],
            'items' => self::itemDiff($oldItems, $newItems),
        ];
    }

    /** Sets every quote-derived column from a draft (totals, cities, risk, budget fit, validity). */
    private function fill(Plan $plan, DraftPlan $draft): void
    {
        $plan->forceFill([
            'region_id' => $draft->region->id,
            'start_date' => $draft->startDate,
            'end_date' => $draft->endDate,
            'currency' => $draft->cost->currency,
            'cost_minor' => $draft->cost->amount,
            'selling_price_minor' => $draft->sellingPrice->amount,
            'margin_minor' => $draft->margin->amount,
            'budget_minor' => $draft->budget->amount,
            'over_budget' => $draft->overBudget,
            'risk_level' => $draft->riskLevel?->value,
            'budget_fit' => $draft->budgetFit,
            'cities' => array_map(fn (CityChoice $city): array => [
                'slug' => $city->destination->slug,
                'name' => $city->destination->name,
                'days' => $city->days,
                'score' => $city->score,
                'reasons' => $city->reasons,
            ], $draft->cities),
            'quote_valid_until' => Carbon::now()->addHours(self::QUOTE_VALID_HOURS),
        ]);
    }

    private function persistDays(Plan $plan, DraftPlan $draft): void
    {
        foreach ($draft->days as $draftDay) {
            $day = new PlanDay;
            $day->forceFill([
                'plan_id' => $plan->id,
                'day_number' => $draftDay->dayNumber,
                'date' => $draftDay->date,
                'destination_id' => $draftDay->destination->id,
                'destination_slug' => $draftDay->destination->slug,
                'destination_name' => $draftDay->destination->name,
                'risk_level' => $draftDay->conditions?->risk?->value,
                'weather' => $draftDay->conditions?->weather?->toArray(),
                'flags' => $draftDay->conditions?->flagsArray() ?? [],
                'summary' => $draftDay->summary,
            ])->save();

            foreach ($draftDay->items as $position => $draftItem) {
                (new PlanItem)->forceFill([
                    'plan_day_id' => $day->id,
                    'position' => $position + 1,
                    'kind' => $draftItem->kind,
                    'title' => $draftItem->title,
                    'attraction_id' => $draftItem->attractionId,
                    'cost_minor' => $draftItem->cost->amount,
                    'currency' => $draftItem->cost->currency,
                    'price_source' => $draftItem->priceSource,
                ])->save();
            }
        }
    }

    /** @return array<string, array{dayNumber: int, kind: string, title: string, cost: int}> keyed by day, kind and title */
    private static function itemCosts(Plan $plan): array
    {
        $items = [];
        foreach ($plan->days as $day) {
            foreach ($day->items as $item) {
                $key = "{$day->day_number}|{$item->kind->value}|{$item->title}";
                $items[$key] = ['dayNumber' => $day->day_number, 'kind' => $item->kind->value, 'title' => $item->title, 'cost' => ($items[$key]['cost'] ?? 0) + $item->cost_minor];
            }
        }

        return $items;
    }

    /**
     * Items whose cost changed, appeared or disappeared.
     *
     * @param  array<string, array{dayNumber: int, kind: string, title: string, cost: int}>  $old
     * @param  array<string, array{dayNumber: int, kind: string, title: string, cost: int}>  $new
     * @return list<array{dayNumber: int, kind: string, title: string, previous: int|null, current: int|null, change: int}>
     */
    private static function itemDiff(array $old, array $new): array
    {
        $diff = [];
        foreach ($old + $new as $key => $item) {
            $previous = $old[$key]['cost'] ?? null;
            $current = $new[$key]['cost'] ?? null;
            if ($previous === $current) {
                continue;
            }

            $diff[] = [
                'dayNumber' => $item['dayNumber'],
                'kind' => $item['kind'],
                'title' => $item['title'],
                'previous' => $previous,
                'current' => $current,
                'change' => ($current ?? 0) - ($previous ?? 0),
            ];
        }

        usort($diff, fn (array $a, array $b): int => [$a['dayNumber'], $a['kind'], $a['title']] <=> [$b['dayNumber'], $b['kind'], $b['title']]);

        return $diff;
    }

    /** Free tier: 500 new plans per calendar month (UTC). Replays return before this check, so they never count. */
    private function assertQuota(Agency $agency): void
    {
        $quota = $agency->tier->monthlyPlanQuota();
        if ($quota === null || UsageReport::plansThisMonth($agency->id) < $quota) {
            return;
        }

        $reset = CarbonImmutable::now('UTC')->startOfMonth()->addMonth();

        throw new ProblemException(
            429,
            'plan-quota-exceeded',
            'Monthly plan quota reached.',
            "The {$agency->tier->value} tier allows {$quota} new plans per calendar month (UTC). The quota resets at {$reset->format('Y-m-d\TH:i:s\Z')}.",
            ['quota' => $quota, 'resetsAt' => $reset->format('Y-m-d\TH:i:s\Z')],
            ['Retry-After' => (string) max(1, (int) ceil(CarbonImmutable::now('UTC')->diffInSeconds($reset, true)))],
        );
    }

    private function replay(Plan $plan, string $hash): PlanResult
    {
        if (! hash_equals($plan->request_hash, $hash)) {
            throw new ProblemException(
                422,
                'idempotency-key-reused',
                'Idempotency-Key already used.',
                'This Idempotency-Key was already used with a different request body. Use a new key for a new request.',
            );
        }

        return new PlanResult($plan, true);
    }

    private function findByKey(Agency $agency, string $idempotencyKey): ?Plan
    {
        // Explicit agency filter instead of the request-bound scope, so this also works outside HTTP.
        return Plan::query()
            ->withoutGlobalScope(AgencyScope::class)
            ->where('agency_id', $agency->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }
}
