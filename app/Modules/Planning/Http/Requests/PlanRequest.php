<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Requests;

use App\Modules\Agencies\Enums\Locale;
use App\Modules\Agencies\Models\Agency;
use App\Modules\Catalogue\Contracts\Tag;
use App\Modules\Planning\Enums\Pace;
use App\Modules\Planning\Planner\PlanInput;
use App\Shared\Currency;
use App\Shared\Money;
use App\Shared\PriceTier;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /v1/plans body (DESIGN.md §5). Only validated fields reach the planner;
 * anything else in the body is ignored and not stored.
 */
final class PlanRequest extends FormRequest
{
    public const int MAX_BUDGET_MINOR = 1_000_000_000_000;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'region' => ['required', 'string', 'max:8', Rule::exists('regions', 'code')],
            'origin' => ['required', 'string', 'size:3', Rule::exists('airports', 'code')],
            'startDate' => [
                'required', 'string', 'date_format:Y-m-d', 'after_or_equal:tomorrow',
                'before_or_equal:'.CarbonImmutable::today()->addYear()->toDateString(),
            ],
            'days' => ['required', 'integer', 'between:1,21'],
            'travellers' => ['required', 'integer', 'between:1,50'],
            'budget' => ['required', 'array:amount,currency'],
            'budget.amount' => ['required', 'integer', 'min:1', 'max:'.self::MAX_BUDGET_MINOR],
            'budget.currency' => ['required', 'string', Rule::enum(Currency::class)],
            'interests' => ['required', 'array', 'list', 'min:1', 'max:5'],
            'interests.*' => ['required', 'string', 'distinct', Rule::enum(Tag::class)],
            'pace' => ['required', 'string', Rule::enum(Pace::class)],
            'hotelTier' => ['required', 'string', Rule::enum(PriceTier::class)],
            'locale' => ['sometimes', 'string', Rule::enum(Locale::class)],
            'externalRef' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }

    /**
     * The validated body with numbers as integers, as stored on the plan and hashed for idempotency.
     *
     * @return array<string, mixed>
     */
    public function body(): array
    {
        $body = [
            'region' => $this->string('region')->toString(),
            'origin' => $this->string('origin')->toString(),
            'startDate' => $this->string('startDate')->toString(),
            'days' => $this->integer('days'),
            'travellers' => $this->integer('travellers'),
            'budget' => ['amount' => $this->budgetAmount(), 'currency' => $this->string('budget.currency')->toString()],
            'interests' => $this->interests(),
            'pace' => $this->string('pace')->toString(),
            'hotelTier' => $this->string('hotelTier')->toString(),
        ];

        if ($this->has('locale')) {
            $body['locale'] = $this->string('locale')->toString();
        }

        if ($this->has('externalRef')) {
            $body['externalRef'] = $this->externalRef();
        }

        return $body;
    }

    /** @return list<string> */
    private function interests(): array
    {
        $interests = [];
        foreach ($this->array('interests') as $interest) {
            if (is_string($interest)) {
                $interests[] = $interest;
            }
        }

        return $interests;
    }

    public function toInput(Agency $agency): PlanInput
    {
        return new PlanInput(
            regionCode: $this->string('region')->toString(),
            originCode: $this->string('origin')->toString(),
            startDate: CarbonImmutable::createFromFormat('!Y-m-d', $this->string('startDate')->toString(), 'UTC')
                ?: CarbonImmutable::today('UTC'),
            days: $this->integer('days'),
            travellers: $this->integer('travellers'),
            budget: new Money($this->budgetAmount(), Currency::from($this->string('budget.currency')->toString())),
            interests: array_map(Tag::from(...), $this->interests()),
            pace: Pace::from($this->string('pace')->toString()),
            hotelTier: PriceTier::from($this->string('hotelTier')->toString()),
            locale: $this->enum('locale', Locale::class) ?? $agency->locale,
            markupBps: $agency->markup_bps,
        );
    }

    public function externalRef(): ?string
    {
        $value = $this->input('externalRef');

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function budgetAmount(): int
    {
        return $this->integer('budget.amount');
    }
}
