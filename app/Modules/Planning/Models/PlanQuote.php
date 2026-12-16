<?php

declare(strict_types=1);

namespace App\Modules\Planning\Models;

use App\Shared\Currency;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * The totals a plan had before a reprice replaced them. Reached only through its Plan.
 *
 * @property string $id
 * @property string $plan_id
 * @property Currency $currency
 * @property int $cost_minor
 * @property int $selling_price_minor
 * @property int $margin_minor
 * @property bool $over_budget
 * @property string|null $risk_level
 * @property CarbonImmutable $quoted_at
 * @property CarbonImmutable $quote_valid_until
 * @property CarbonImmutable $replaced_at
 */
#[WithoutTimestamps]
final class PlanQuote extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'cost_minor' => 'integer',
            'selling_price_minor' => 'integer',
            'margin_minor' => 'integer',
            'over_budget' => 'boolean',
            'quoted_at' => 'immutable_datetime',
            'quote_valid_until' => 'immutable_datetime',
            'replaced_at' => 'immutable_datetime',
        ];
    }
}
