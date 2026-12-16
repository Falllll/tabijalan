<?php

declare(strict_types=1);

namespace App\Modules\Planning\Models;

use App\Modules\Agencies\Enums\Locale;
use App\Modules\Agencies\Tenancy\AgencyScope;
use App\Modules\Planning\Enums\PlanStatus;
use App\Shared\Currency;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A quoted trip. Agency-owned: the AgencyScope limits every query to the authenticated agency.
 * No mass assignment: PlanService sets attributes explicitly.
 *
 * @property string $id
 * @property string $agency_id
 * @property string|null $idempotency_key
 * @property string|null $external_ref
 * @property string $region_id
 * @property array<string, mixed> $request
 * @property string $request_hash
 * @property Locale $locale
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable $end_date
 * @property int $travellers
 * @property Currency $currency
 * @property int $cost_minor
 * @property int $selling_price_minor
 * @property int $margin_minor
 * @property int $budget_minor
 * @property bool $over_budget
 * @property string|null $risk_level null = not assessed
 * @property list<array{slug: string, name: string, days: int, score: int, reasons: list<string>}> $cities
 * @property array{applied: string|null, originalHotelTier: string, hotelTier: string, originalCityCount: int, cityCount: int}|null $budget_fit
 * @property CarbonImmutable $quote_valid_until
 * @property int|null $monitored_price_minor selling price the last price webhook (or the save) was based on
 * @property CarbonImmutable|null $last_checked_at
 * @property PlanStatus $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, PlanDay> $days
 * @property-read Collection<int, PlanQuote> $quotes
 */
#[ScopedBy([AgencyScope::class])]
final class Plan extends Model
{
    use HasUuids;

    /** @var list<string> */
    protected $guarded = ['*'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'request' => 'array',
            'locale' => Locale::class,
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'travellers' => 'integer',
            'currency' => Currency::class,
            'cost_minor' => 'integer',
            'selling_price_minor' => 'integer',
            'margin_minor' => 'integer',
            'budget_minor' => 'integer',
            'over_budget' => 'boolean',
            'cities' => 'array',
            'budget_fit' => 'array',
            'quote_valid_until' => 'immutable_datetime',
            'monitored_price_minor' => 'integer',
            'last_checked_at' => 'immutable_datetime',
            'status' => PlanStatus::class,
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<PlanDay, $this> */
    public function days(): HasMany
    {
        return $this->hasMany(PlanDay::class)->orderBy('day_number');
    }

    /** @return HasMany<PlanQuote, $this> */
    public function quotes(): HasMany
    {
        return $this->hasMany(PlanQuote::class)->orderByDesc('replaced_at');
    }
}
