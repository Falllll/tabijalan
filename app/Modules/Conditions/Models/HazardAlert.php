<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Models;

use App\Modules\Conditions\Contracts\AlertLevel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A natural-hazard alert from an external feed (GDACS), upserted by (source, external_id).
 *
 * @property string $id
 * @property string $source
 * @property string $external_id
 * @property string $type
 * @property AlertLevel $level
 * @property string $title
 * @property float|null $latitude
 * @property float|null $longitude
 * @property int $affected_radius_km
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $ends_at null = ongoing
 * @property string|null $url
 * @property CarbonImmutable $fetched_at
 */
final class HazardAlert extends Model
{
    use HasUuids;

    /** Radius checks prefilter with a box this wide, so no alert may claim a larger radius. */
    public const int MAX_RADIUS_KM = 500;

    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'level' => AlertLevel::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'affected_radius_km' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'fetched_at' => 'immutable_datetime',
        ];
    }
}
