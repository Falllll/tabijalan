<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Controllers;

use App\Modules\Agencies\Models\Agency;
use App\Modules\Agencies\Tenancy\CurrentAgency;
use App\Modules\Planning\Http\Middleware\RequireIdempotencyKey;
use App\Modules\Planning\Http\Requests\PlanRequest;
use App\Modules\Planning\Http\Resources\PlanResource;
use App\Modules\Planning\Models\Plan;
use App\Modules\Planning\Services\PlanService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;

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

    private static function withDays(Plan $plan): Plan
    {
        return $plan->load(['days.items']);
    }

    private function agency(): Agency
    {
        return $this->currentAgency->get() ?? throw new AuthenticationException;
    }
}
