<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Jobs;

use App\Modules\Agencies\Usage\UsageReport;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Daily: rolls usage_events older than 30 days into usage_daily (per agency, day, endpoint) and
 * deletes them, in one transaction. Re-running adds to existing rows only for newly old events.
 */
final class PruneUsage implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $cutoff = CarbonImmutable::today('UTC')->subDays(UsageReport::DAYS - 1);

        DB::transaction(function () use ($cutoff): void {
            $groups = DB::table('usage_events')
                ->selectRaw('agency_id, substr(created_at, 1, 10) as day, endpoint, count(*) as requests, sum(case when status >= 400 then 1 else 0 end) as errors, sum(duration_ms) as total')
                ->where('created_at', '<', $cutoff)
                ->groupBy('agency_id', 'day', 'endpoint')
                ->get();

            foreach ($groups as $row) {
                $key = ['agency_id' => $row->agency_id, 'date' => $row->day, 'endpoint' => $row->endpoint];
                $existing = DB::table('usage_daily')->where($key)->first() ?? (object) ['requests' => 0, 'errors' => 0, 'total_duration_ms' => 0];

                DB::table('usage_daily')->updateOrInsert($key, [
                    'requests' => self::int($existing->requests) + self::int($row->requests),
                    'errors' => self::int($existing->errors) + self::int($row->errors),
                    'total_duration_ms' => self::int($existing->total_duration_ms) + self::int($row->total),
                ]);
            }

            DB::table('usage_events')->where('created_at', '<', $cutoff)->delete();
        });
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }
}
