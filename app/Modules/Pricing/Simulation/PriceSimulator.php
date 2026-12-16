<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Simulation;

use App\Modules\Pricing\Models\PricePoint;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * Appends one point per active series (travel date today or later) per hour. Idempotent: a series
 * that already has a point in that hour is skipped, so re-running a tick or a backfill adds nothing.
 * One query reads the latest point of every series and one bulk insert writes the new ones.
 */
final class PriceSimulator
{
    /** @return int points appended */
    public function tick(CarbonImmutable $at): int
    {
        $bucketStart = $at->utc()->startOfHour();
        $bucketEnd = $bucketStart->addHour();
        $bucket = PriceWalk::hourBucket($bucketStart);

        $latest = PricePoint::query()
            ->joinSub(
                fn (Builder $query) => $query->from('price_points')
                    ->select(['route_key', 'travel_date'])
                    ->selectRaw('max(observed_at) as latest_at')
                    ->where('travel_date', '>=', $bucketStart->toDateString())
                    ->where('observed_at', '<', $bucketEnd)
                    ->groupBy(['route_key', 'travel_date']),
                'latest',
                fn (JoinClause $join) => $join->on('price_points.route_key', '=', 'latest.route_key')
                    ->on('price_points.travel_date', '=', 'latest.travel_date')
                    ->on('price_points.observed_at', '=', 'latest.latest_at'),
            )
            ->select('price_points.*')
            ->orderBy('price_points.route_key')
            ->orderBy('price_points.travel_date')
            ->get();

        $rows = [];
        $seen = [];
        foreach ($latest as $previous) {
            $series = $previous->route_key.'|'.$previous->travel_date;
            if (isset($seen[$series]) || $previous->observed_at->greaterThanOrEqualTo($bucketStart)) {
                $seen[$series] = true;

                continue;
            }
            $seen[$series] = true;

            $walk = PriceWalk::next($previous->walk_bps, $previous->route_key, $previous->travel_date, $bucket);
            $days = PriceHistory::daysToDeparture($bucketStart, CarbonImmutable::parse($previous->travel_date, 'UTC'));

            $rows[] = [
                'route_key' => $previous->route_key,
                'travel_date' => $previous->travel_date,
                'price_minor' => PriceWalk::price($previous->base_minor, $walk, $days),
                'currency' => $previous->currency->value,
                'observed_at' => $bucketStart->format('Y-m-d H:i:s'),
                'source' => 'simulated',
                'base_minor' => $previous->base_minor,
                'walk_bps' => $walk,
            ];
        }

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk($rows, 500) as $chunk) {
                PricePoint::query()->insert($chunk);
            }
        });

        return count($rows);
    }

    /** One tick for each of the last $hours hours, oldest first. Series never go back before their first point. */
    public function backfill(int $hours, CarbonImmutable $now): int
    {
        $appended = 0;
        for ($h = $hours - 1; $h >= 0; $h--) {
            $appended += $this->tick($now->subHours($h));
        }

        return $appended;
    }
}
