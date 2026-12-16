<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Usage;

use App\Modules\Agencies\Models\Agency;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Requests per day and per endpoint over the last 30 days (raw events + rolled-up days),
 * the tier's limits, and this month's plan count against the quota.
 */
final class UsageReport
{
    public const int DAYS = 30;

    /** @return array<string, mixed> */
    public function for(Agency $agency): array
    {
        $since = CarbonImmutable::today('UTC')->subDays(self::DAYS - 1);
        $rows = [];

        foreach (DB::table('usage_events')
            ->selectRaw('substr(created_at, 1, 10) as day, endpoint, count(*) as requests, sum(case when status >= 400 then 1 else 0 end) as errors')
            ->where('agency_id', $agency->id)
            ->where('created_at', '>=', $since)
            ->groupBy('day', 'endpoint')
            ->get() as $row) {
            $rows[] = [self::str($row->day ?? null), self::str($row->endpoint ?? null), self::int($row->requests ?? 0), self::int($row->errors ?? 0)];
        }

        foreach (DB::table('usage_daily')
            ->where('agency_id', $agency->id)
            ->where('date', '>=', $since->toDateString())
            ->get(['date', 'endpoint', 'requests', 'errors']) as $row) {
            $rows[] = [substr(self::str($row->date ?? null), 0, 10), self::str($row->endpoint ?? null), self::int($row->requests ?? 0), self::int($row->errors ?? 0)];
        }

        $byDay = [];
        $byEndpoint = [];
        foreach ($rows as [$day, $endpoint, $requests, $errors]) {
            $byDay[$day] ??= ['date' => $day, 'requests' => 0, 'errors' => 0];
            $byDay[$day]['requests'] += $requests;
            $byDay[$day]['errors'] += $errors;
            $byEndpoint[$endpoint] ??= ['endpoint' => $endpoint, 'requests' => 0, 'errors' => 0];
            $byEndpoint[$endpoint]['requests'] += $requests;
            $byEndpoint[$endpoint]['errors'] += $errors;
        }
        ksort($byDay);
        ksort($byEndpoint);

        $quota = $agency->tier->monthlyPlanQuota();
        $plans = self::plansThisMonth($agency->id);

        return [
            'period' => ['from' => $since->toDateString(), 'to' => CarbonImmutable::today('UTC')->toDateString()],
            'tier' => $agency->tier->value,
            'limits' => [
                'requestsPerMinute' => $agency->tier->requestsPerMinute(),
                'plansPerMonth' => $quota,
            ],
            'plansThisMonth' => [
                'count' => $plans,
                'remaining' => $quota === null ? null : max(0, $quota - $plans),
                'resetsAt' => CarbonImmutable::now('UTC')->startOfMonth()->addMonth()->format('Y-m-d\TH:i:s\Z'),
            ],
            'byDay' => array_values($byDay),
            'byEndpoint' => array_values($byEndpoint),
        ];
    }

    /** Plans created this calendar month (UTC). Idempotent replays create no plan, so they never count. */
    public static function plansThisMonth(string $agencyId): int
    {
        return DB::table('plans')
            ->where('agency_id', $agencyId)
            ->where('created_at', '>=', CarbonImmutable::now('UTC')->startOfMonth())
            ->count();
    }

    private static function str(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
