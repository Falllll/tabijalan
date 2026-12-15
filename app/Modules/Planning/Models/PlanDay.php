<?php

declare(strict_types=1);

namespace App\Modules\Planning\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Reached only through its Plan, which carries the agency scope.
 *
 * @property string $id
 * @property string $plan_id
 * @property int $day_number
 * @property CarbonImmutable $date
 * @property string $destination_id
 * @property string $destination_slug
 * @property string $destination_name
 * @property string|null $risk_level null = not assessed
 * @property array<string, mixed>|null $weather
 * @property list<array<string, mixed>> $flags
 * @property string $summary
 * @property-read Collection<int, PlanItem> $items
 */
#[WithoutTimestamps]
final class PlanDay extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
            'date' => 'immutable_date',
            'weather' => 'array',
            'flags' => 'array',
        ];
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return HasMany<PlanItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PlanItem::class)->orderBy('position');
    }
}
