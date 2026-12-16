<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Http\Middleware;

use App\Modules\Agencies\Tenancy\CurrentAgency;
use App\Modules\Agencies\Usage\UsageEvent;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Terminable: after the response is sent, writes one usage_events row for every authenticated
 * /v1 request (route name, status, duration). Unauthenticated requests are not metered.
 */
final class RecordUsage
{
    private const string STARTED = '_usage_started_ns';

    public function __construct(private readonly CurrentAgency $agency) {}

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(self::STARTED, hrtime(true));

        /** @var Response */
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $agency = $this->agency->get();
        if ($agency === null) {
            return;
        }

        $started = $request->attributes->get(self::STARTED);
        $durationMs = is_int($started) ? intdiv(hrtime(true) - $started, 1_000_000) : 0;
        $route = $request->route();
        $name = $route instanceof Route ? $route->getName() : null;

        try {
            (new UsageEvent)->forceFill([
                'agency_id' => $agency->id,
                'endpoint' => is_string($name) ? $name : 'unknown',
                'status' => $response->getStatusCode(),
                'duration_ms' => $durationMs,
                'created_at' => CarbonImmutable::now(),
            ])->save();
        } catch (Throwable $exception) {
            // Metering must never break a response that was already sent.
            report($exception);
        }
    }
}
