<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/**
 * One stored daily forecast. The table's key is (destination_id, date); Eloquent has no composite
 * keys, so rows are written with upsert() and only read through this model.
 *
 * @property string $destination_id
 * @property CarbonImmutable $date local date in the destination's time zone
 * @property float|null $temp_max_c
 * @property float|null $temp_min_c
 * @property int|null $precip_probability
 * @property int|null $weather_code
 * @property CarbonImmutable $fetched_at
 * @property bool $stale
 */
#[WithoutTimestamps]
final class WeatherForecast extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'destination_id';

    protected $keyType = 'string';

    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'date' => 'immutable_date',
            'temp_max_c' => 'float',
            'temp_min_c' => 'float',
            'precip_probability' => 'integer',
            'weather_code' => 'integer',
            'fetched_at' => 'immutable_datetime',
            'stale' => 'boolean',
        ];
    }
}
