<?php

declare(strict_types=1);

namespace App\Modules\Planning\Planner;

use App\Modules\Catalogue\Contracts\RegionData;
use App\Shared\Money;
use Carbon\CarbonImmutable;

final readonly class DraftPlan
{
    /**
     * @param  list<CityChoice>  $cities  in route order
     * @param  list<DraftDay>  $days
     */
    public function __construct(
        public RegionData $region,
        public CarbonImmutable $startDate,
        public CarbonImmutable $endDate,
        public Money $cost,
        public Money $sellingPrice,
        public Money $margin,
        public Money $budget,
        public bool $overBudget,
        public Money $budgetGap,
        public array $cities,
        public array $days,
    ) {}
}
