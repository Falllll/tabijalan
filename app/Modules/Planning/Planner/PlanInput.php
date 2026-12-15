<?php

declare(strict_types=1);

namespace App\Modules\Planning\Planner;

use App\Modules\Agencies\Enums\Locale;
use App\Modules\Catalogue\Contracts\Tag;
use App\Modules\Planning\Enums\Pace;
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
    ) {}
}
