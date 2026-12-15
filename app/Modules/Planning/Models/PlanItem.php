<?php

declare(strict_types=1);

namespace App\Modules\Planning\Models;

use App\Modules\Planning\Enums\ItemKind;
use App\Shared\Currency;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $plan_day_id
 * @property int $position
 * @property ItemKind $kind
 * @property string $title
 * @property string|null $attraction_id
 * @property int $cost_minor in the plan currency
 * @property Currency $currency
 * @property string $price_source
 */
#[WithoutTimestamps]
final class PlanItem extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'kind' => ItemKind::class,
            'cost_minor' => 'integer',
            'currency' => Currency::class,
        ];
    }
}
