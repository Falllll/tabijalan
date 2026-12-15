<?php

declare(strict_types=1);

namespace App\Modules\Planning\Services;

use App\Modules\Agencies\Models\Agency;
use App\Modules\Agencies\Tenancy\AgencyScope;
use App\Modules\Planning\Enums\PlanStatus;
use App\Modules\Planning\Models\Plan;
use App\Modules\Planning\Models\PlanDay;
use App\Modules\Planning\Models\PlanItem;
use App\Modules\Planning\Planner\CityChoice;
use App\Modules\Planning\Planner\DraftPlan;
use App\Modules\Planning\Planner\PlanInput;
use App\Modules\Planning\Planner\TripPlanner;
use App\Shared\Problems\ProblemException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Creates plans idempotently:
 *  - same agency + key + body hash  -> the stored plan, replayed
 *  - same agency + key, other body  -> 422 idempotency-key-reused
 *  - two requests racing on one key -> the loser hits the unique index and replays the winner's plan
 */
final readonly class PlanService
{
    public const int QUOTE_VALID_HOURS = 24;

    public function __construct(
        private TripPlanner $planner,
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
            $plan = $this->db->transaction(fn (): Plan => $this->persist($agency, $idempotencyKey, $request, $hash, $input, $externalRef, $draft));
        } catch (UniqueConstraintViolationException) {
            $winner = $this->findByKey($agency, $idempotencyKey)
                ?? throw new LogicException('Unique violation on (agency_id, idempotency_key) but no plan holds the key.');

            return $this->replay($winner, $hash);
        }

        return new PlanResult($plan, false);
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

    /** @param  array<string, mixed>  $request */
    private function persist(Agency $agency, string $idempotencyKey, array $request, string $hash, PlanInput $input, ?string $externalRef, DraftPlan $draft): Plan
    {
        $plan = new Plan;
        $plan->forceFill([
            'agency_id' => $agency->id,
            'idempotency_key' => $idempotencyKey,
            'external_ref' => $externalRef,
            'region_id' => $draft->region->id,
            'request' => $request,
            'request_hash' => $hash,
            'locale' => $input->locale,
            'start_date' => $draft->startDate,
            'end_date' => $draft->endDate,
            'travellers' => $input->travellers,
            'currency' => $draft->cost->currency,
            'cost_minor' => $draft->cost->amount,
            'selling_price_minor' => $draft->sellingPrice->amount,
            'margin_minor' => $draft->margin->amount,
            'budget_minor' => $draft->budget->amount,
            'over_budget' => $draft->overBudget,
            'risk_level' => null,
            'cities' => array_map(fn (CityChoice $city): array => [
                'slug' => $city->destination->slug,
                'name' => $city->destination->name,
                'days' => $city->days,
                'score' => $city->score,
                'reasons' => $city->reasons,
            ], $draft->cities),
            'quote_valid_until' => Carbon::now()->addHours(self::QUOTE_VALID_HOURS),
            'status' => PlanStatus::Quoted,
        ])->save();

        foreach ($draft->days as $draftDay) {
            $day = new PlanDay;
            $day->forceFill([
                'plan_id' => $plan->id,
                'day_number' => $draftDay->dayNumber,
                'date' => $draftDay->date,
                'destination_id' => $draftDay->destination->id,
                'destination_slug' => $draftDay->destination->slug,
                'destination_name' => $draftDay->destination->name,
                'risk_level' => null,
                'weather' => null,
                'flags' => [],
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

        return $plan;
    }
}
