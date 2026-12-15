<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * @property string $id
 * @property string $region_id
 * @property string $slug
 * @property string $name
 * @property string $timezone IANA zone, e.g. Asia/Makassar
 * @property float $latitude
 * @property float $longitude
 * @property string $airport_code nearest airport with scheduled passenger flights
 * @property list<string> $tags values of Tag
 * @property list<int> $best_months 1-12
 * @property array{budget: int, mid: int, luxury: int} $daily_cost_minor per person per day, region currency
 * @property array<int, array{avgTempC: float|int, rainyDays: int}> $climate_normals keyed by month 1-12
 * @property-read Region $region
 * @property-read Airport $airport
 * @property-read Collection<int, Attraction> $attractions
 */
#[Fillable([
    'region_id', 'slug', 'name', 'timezone', 'latitude', 'longitude', 'airport_code',
    'tags', 'best_months', 'daily_cost_minor', 'climate_normals',
])]
final class Destination extends Model
{
    use HasUuids;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'tags' => 'array',
            'best_months' => 'array',
            'daily_cost_minor' => 'array',
            'climate_normals' => 'array',
        ];
    }

    /**
     * Long-term climate normal for a month (1-12).
     *
     * @return array{avgTempC: float, rainyDays: int}
     */
    public function climateNormal(int $month): array
    {
        $normal = $this->climate_normals[$month]
            ?? throw new LogicException("Destination {$this->slug} has no climate normal for month {$month}.");

        return ['avgTempC' => (float) $normal['avgTempC'], 'rainyDays' => $normal['rainyDays']];
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** @return BelongsTo<Airport, $this> */
    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'airport_code', 'code');
    }

    /** @return HasMany<Attraction, $this> */
    public function attractions(): HasMany
    {
        return $this->hasMany(Attraction::class);
    }
}
