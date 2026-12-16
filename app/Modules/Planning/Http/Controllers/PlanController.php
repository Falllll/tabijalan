<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Controllers;

use App\Modules\Agencies\Models\Agency;
use App\Modules\Agencies\Tenancy\CurrentAgency;
use App\Modules\Planning\Enums\PlanStatus;
use App\Modules\Planning\Http\Middleware\RequireIdempotencyKey;
use App\Modules\Planning\Http\Requests\ListPlansRequest;
use App\Modules\Planning\Http\Requests\PlanRequest;
use App\Modules\Planning\Http\Requests\UpdatePlanRequest;
use App\Modules\Planning\Http\Resources\PlanResource;
use App\Modules\Planning\Http\Resources\PlanSummaryResource;
use App\Modules\Planning\Models\Plan;
use App\Modules\Planning\Services\PlanAlternatives;
use App\Modules\Planning\Services\PlanService;
use App\Shared\Http\MoneyJson;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class PlanController
{
    public function __construct(private readonly CurrentAgency $currentAgency) {}

    public function store(PlanRequest $request, PlanService $plans): JsonResponse
    {
        $agency = $this->agency();

        $result = $plans->create(
            $agency,
            (string) $request->header(RequireIdempotencyKey::HEADER),
            $request->body(),
            $request->toInput($agency),
            $request->externalRef(),
        );

        $response = (new PlanResource(self::withDays($result->plan)))->response()->setStatusCode($result->replayed ? 200 : 201);

        if ($result->replayed) {
            $response->headers->set('Idempotent-Replayed', 'true');
        }

        return $response;
    }

    /**
     * The agency scope limits the query, so another agency's plan is a 404, exactly like a plan that
     * does not exist: the response never reveals that it exists.
     */
    public function show(string $id): PlanResource
    {
        $this->agency();

        return new PlanResource(self::withDays(Plan::query()->findOrFail($id)));
    }

    /** Filters: status, start date range, externalRef. Newest first, cursor pagination. */
    public function index(ListPlansRequest $request): AnonymousResourceCollection
    {
        $this->agency();

        $status = $request->filter('status');
        $from = $request->filter('startFrom');
        $to = $request->filter('startTo');
        $ref = $request->filter('externalRef');

        $plans = Plan::query()
            ->when($status !== null, fn (Builder $q) => $q->where('status', $status))
            ->when($from !== null, fn (Builder $q) => $q->whereDate('start_date', '>=', $from))
            ->when($to !== null, fn (Builder $q) => $q->whereDate('start_date', '<=', $to))
            ->when($ref !== null, fn (Builder $q) => $q->where('external_ref', $ref))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($request->limit())
            ->withQueryString();

        return PlanSummaryResource::collection($plans);
    }

    /** Save (monitored: risk and price webhooks) or archive a plan, and/or set externalRef. */
    public function update(UpdatePlanRequest $request, string $id): PlanResource
    {
        $this->agency();
        $plan = Plan::query()->findOrFail($id);

        $status = $request->status();
        if ($status !== null) {
            if ($status === PlanStatus::Saved && $plan->status !== PlanStatus::Saved) {
                // Monitoring compares future prices with the price at save time.
                $plan->forceFill(['monitored_price_minor' => $plan->selling_price_minor]);
            }
            $plan->forceFill(['status' => $status]);
        }

        if ($request->hasExternalRef()) {
            $plan->forceFill(['external_ref' => $request->externalRef()]);
        }

        $plan->save();

        return new PlanResource(self::withDays($plan));
    }

    /** New quote with current prices for the stored request; the old totals are kept in the history. */
    public function reprice(string $id, PlanService $plans): JsonResponse
    {
        $agency = $this->agency();
        $plan = Plan::query()->findOrFail($id);
        $diff = $plans->reprice($plan, $agency);
        $currency = $plan->currency;

        $money = fn (int $cost, int $sellingPrice, int $margin): array => [
            'cost' => MoneyJson::of($cost, $currency),
            'sellingPrice' => MoneyJson::of($sellingPrice, $currency),
            'margin' => MoneyJson::of($margin, $currency),
        ];

        return (new PlanResource(self::withDays($plan)))->additional(['diff' => [
            'previous' => $money(...array_values($diff['previous'])),
            'current' => $money(...array_values($diff['current'])),
            'change' => $money(
                $diff['current']['cost'] - $diff['previous']['cost'],
                $diff['current']['sellingPrice'] - $diff['previous']['sellingPrice'],
                $diff['current']['margin'] - $diff['previous']['margin'],
            ),
            'items' => array_map(fn (array $item): array => [
                'dayNumber' => $item['dayNumber'],
                'kind' => $item['kind'],
                'title' => $item['title'],
                'previous' => $item['previous'] === null ? null : MoneyJson::of($item['previous'], $currency),
                'current' => $item['current'] === null ? null : MoneyJson::of($item['current'], $currency),
                'change' => MoneyJson::of($item['change'], $currency),
            ], $diff['items']),
        ]])->response();
    }

    public function alternatives(string $id, PlanAlternatives $alternatives): JsonResponse
    {
        $agency = $this->agency();

        return new JsonResponse(['data' => $alternatives->for(Plan::query()->findOrFail($id), $agency)]);
    }

    private static function withDays(Plan $plan): Plan
    {
        return $plan->load(['days.items']);
    }

    private function agency(): Agency
    {
        return $this->currentAgency->get() ?? throw new AuthenticationException;
    }
}
