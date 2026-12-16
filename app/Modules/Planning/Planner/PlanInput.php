<?php

declare(strict_types=1);

namespace App\Modules\Planning\Planner;

use App\Modules\Agencies\Enums\Locale;
use App\Modules\Catalogue\Contracts\Tag;
use App\Modules\Planning\Enums\Pace;
use App\Shared\Currency;
use App\Shared\Money;
use App\Shared\PriceTier;
use Carbon\CarbonImmutable;

final readonly class PlanInput
{
    /** @param  list<Tag>  $interests */
    public function __construct(
        public string $regionCode,
        public string $originCode,
        public CarbonImmutable $startDate,
        public int $days,
        public int $travellers,
        public Money $budget,
        public array $interests,
        public Pace $pace,
        public PriceTier $hotelTier,
        public Locale $locale,
        public int $markupBps,
        /** Budget fitting: plan at most this many cities (null = as the pace says). */
        public ?int $maxCities = null,
    ) {}

    public function withHotelTier(PriceTier $tier): self
    {
        return new self($this->regionCode, $this->originCode, $this->startDate, $this->days, $this->travellers, $this->budget, $this->interests, $this->pace, $tier, $this->locale, $this->markupBps, $this->maxCities);
    }

    public function withMaxCities(int $maxCities): self
    {
        return new self($this->regionCode, $this->originCode, $this->startDate, $this->days, $this->travellers, $this->budget, $this->interests, $this->pace, $this->hotelTier, $this->locale, $this->markupBps, max(1, $maxCities));
    }

    public function withStartDate(CarbonImmutable $startDate): self
    {
        return new self($this->regionCode, $this->originCode, $startDate, $this->days, $this->travellers, $this->budget, $this->interests, $this->pace, $this->hotelTier, $this->locale, $this->markupBps, $this->maxCities);
    }

    /**
     * Rebuilds the input from a plan's stored request body (reprice, alternatives, recheck), with the
     * agency's current markup.
     *
     * @param  array<string, mixed>  $request
     */
    public static function fromStoredRequest(array $request, Locale $locale, int $markupBps): self
    {
        $interests = [];
        foreach (is_array($request['interests'] ?? null) ? $request['interests'] : [] as $interest) {
            $tag = is_string($interest) ? Tag::tryFrom($interest) : null;
            if ($tag !== null) {
                $interests[] = $tag;
            }
        }

        $budget = is_array($request['budget'] ?? null) ? $request['budget'] : [];

        return new self(
            regionCode: self::str($request, 'region'),
            originCode: self::str($request, 'origin'),
            startDate: CarbonImmutable::createFromFormat('!Y-m-d', self::str($request, 'startDate'), 'UTC') ?: CarbonImmutable::today('UTC'),
            days: is_int($request['days'] ?? null) ? $request['days'] : 1,
            travellers: is_int($request['travellers'] ?? null) ? $request['travellers'] : 1,
            budget: new Money(is_int($budget['amount'] ?? null) ? $budget['amount'] : 0, Currency::from(is_string($budget['currency'] ?? null) ? $budget['currency'] : 'IDR')),
            interests: $interests,
            pace: Pace::from(self::str($request, 'pace')),
            hotelTier: PriceTier::from(self::str($request, 'hotelTier')),
            locale: $locale,
            markupBps: $markupBps,
        );
    }

    /** @param  array<string, mixed>  $request */
    private static function str(array $request, string $key): string
    {
        return is_string($request[$key] ?? null) ? $request[$key] : '';
    }
}
