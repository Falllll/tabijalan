<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Usage;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $agency_id
 * @property string $endpoint
 * @property int $status
 * @property int $duration_ms
 * @property CarbonImmutable $created_at
 */
final class UsageEvent extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => 'integer', 'duration_ms' => 'integer', 'created_at' => 'immutable_datetime'];
    }
}
