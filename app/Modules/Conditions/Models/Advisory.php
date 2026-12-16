<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Models;

use App\Modules\Conditions\Contracts\AlertLevel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A seeded protest or closure advisory (demo data; titles start with "DEMO:").
 *
 * @property string $id
 * @property string $region_id
 * @property string|null $destination_id
 * @property string $type
 * @property AlertLevel $level
 * @property string $title
 * @property float|null $latitude
 * @property float|null $longitude
 * @property int $radius_km
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable|null $ends_at
 * @property string $source_note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
final class Advisory extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'level' => AlertLevel::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_km' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
