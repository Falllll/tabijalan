<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * When an external feed last answered and last failed.
 *
 * @property string $feed
 * @property CarbonImmutable|null $succeeded_at
 * @property CarbonImmutable|null $failed_at
 * @property string|null $last_error
 */
final class ConditionSync extends Model
{
    public const string WEATHER = 'open-meteo';

    public const string HAZARDS = 'gdacs';

    public $incrementing = false;

    protected $primaryKey = 'feed';

    protected $keyType = 'string';

    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'succeeded_at' => 'immutable_datetime',
            'failed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public static function for(string $feed): ?self
    {
        return self::query()->find($feed);
    }

    public static function recordSuccess(string $feed): void
    {
        $sync = self::query()->findOrNew($feed);
        $sync->forceFill(['feed' => $feed, 'succeeded_at' => CarbonImmutable::now(), 'last_error' => null])->save();
    }

    public static function recordFailure(string $feed, string $error): void
    {
        $sync = self::query()->findOrNew($feed);
        $sync->forceFill(['feed' => $feed, 'failed_at' => CarbonImmutable::now(), 'last_error' => mb_substr($error, 0, 500)])->save();
    }

    /** Failed after the last success (or never succeeded). */
    public function isFailing(): bool
    {
        return $this->failed_at !== null && ($this->succeeded_at === null || $this->failed_at->greaterThan($this->succeeded_at));
    }
}
