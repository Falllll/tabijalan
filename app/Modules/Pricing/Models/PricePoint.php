<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Models;

use App\Shared\Currency;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * One observation of a simulated price. A series is (route_key, travel_date); the latest point is
 * the current price.
 *
 * @property int $id
 * @property string $route_key
 * @property string $travel_date Y-m-d (no date cast: the cast would store "Y-m-d 00:00:00" and break equality lookups)
 * @property int $price_minor
 * @property Currency $currency
 * @property CarbonImmutable $observed_at
 * @property string $source
 * @property int $base_minor formula price the series walks around
 * @property int $walk_bps random-walk factor, 10000 = 1.0
 */
#[WithoutTimestamps]
final class PricePoint extends Model
{
    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price_minor' => 'integer',
            'currency' => Currency::class,
            'observed_at' => 'immutable_datetime',
            'base_minor' => 'integer',
            'walk_bps' => 'integer',
        ];
    }
}
