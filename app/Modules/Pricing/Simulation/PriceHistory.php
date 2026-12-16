<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Simulation;

use App\Modules\Pricing\Models\PricePoint;
use App\Shared\Money;
use Carbon\CarbonImmutable;

/**
 * Stored price series. The first quote of a (route, travel date) starts its series, so every
 * route a plan has used becomes "active" for the hourly simulator.
 */
final class PriceHistory
{
    public function current(string $routeKey, CarbonImmutable $travelDate, Money $base): Money
    {
        $point = PricePoint::query()
            ->where('route_key', $routeKey)
            ->where('travel_date', $travelDate->toDateString())
            ->orderByDesc('observed_at')
            ->orderByDesc('id')
            ->first()
            ?? $this->start($routeKey, $travelDate, $base);

        return new Money($point->price_minor, $point->currency);
    }

    private function start(string $routeKey, CarbonImmutable $travelDate, Money $base): PricePoint
    {
        $now = CarbonImmutable::now()->utc();
        $point = new PricePoint;
        $point->forceFill([
            'route_key' => $routeKey,
            'travel_date' => $travelDate->toDateString(),
            'price_minor' => PriceWalk::price($base->amount, PriceWalk::NEUTRAL, self::daysToDeparture($now, $travelDate)),
            'currency' => $base->currency,
            'observed_at' => $now->startOfHour(),
            'source' => 'simulated',
            'base_minor' => $base->amount,
            'walk_bps' => PriceWalk::NEUTRAL,
        ])->save();

        return $point;
    }

    public static function daysToDeparture(CarbonImmutable $at, CarbonImmutable $travelDate): int
    {
        return max(0, (int) $at->utc()->startOfDay()->diffInDays($travelDate->startOfDay(), false));
    }
}
