<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalogue\Models\Destination;
use App\Modules\Pricing\Contracts\RoutePoint;
use App\Modules\Pricing\Models\PricePoint;
use App\Modules\Pricing\Simulation\DummyPriceProvider;
use App\Modules\Pricing\Simulation\PriceHistory;
use App\Modules\Pricing\Simulation\PriceWalk;
use App\Modules\Pricing\Simulation\Seasonality;
use App\Shared\PriceTier;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * A starting price history, so a fresh database already has points: one point per hotel route
 * (every destination and tier) for each of the next 30 travel dates, at the formula price.
 * `php artisan prices:simulate --hours=24` then walks them. Skips series that already exist.
 */
final class PriceHistorySeeder extends Seeder
{
    public const int DAYS = 30;

    public function run(): void
    {
        $formula = new DummyPriceProvider(new Seasonality);
        $now = CarbonImmutable::now()->utc();
        $today = $now->startOfDay();
        $rows = [];

        foreach (Destination::query()->with('region')->orderBy('slug')->get() as $destination) {
            $point = new RoutePoint($destination->slug, $destination->region->code, $destination->latitude, $destination->longitude);

            foreach (PriceTier::cases() as $tier) {
                for ($d = 0; $d < self::DAYS; $d++) {
                    $date = $today->addDays($d);
                    $base = $formula->hotelNight($point, $tier, $date, $destination->region->currency);
                    $rows[] = [
                        'route_key' => $base->routeKey,
                        'travel_date' => $date->toDateString(),
                        'price_minor' => PriceWalk::price($base->price->amount, PriceWalk::NEUTRAL, PriceHistory::daysToDeparture($now, $date)),
                        'currency' => $base->price->currency->value,
                        'observed_at' => $now->startOfHour(),
                        'source' => 'simulated',
                        'base_minor' => $base->price->amount,
                        'walk_bps' => PriceWalk::NEUTRAL,
                    ];
                }
            }
        }

        $existing = PricePoint::query()->where('travel_date', '>=', $today->toDateString())->where('route_key', 'like', 'hotel:%')
            ->get(['route_key', 'travel_date'])
            ->mapWithKeys(fn (PricePoint $p): array => [$p->route_key.'|'.$p->travel_date => true])
            ->all();

        $new = array_values(array_filter($rows, fn (array $row): bool => ! isset($existing[$row['route_key'].'|'.$row['travel_date']])));

        foreach (array_chunk($new, 300) as $chunk) {
            PricePoint::query()->insert($chunk);
        }
    }
}
