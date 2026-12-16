<?php

declare(strict_types=1);

namespace App\Modules\Planning\Planner;

use App\Modules\Catalogue\Contracts\RegionData;
use App\Modules\Conditions\Contracts\RiskLevel;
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
        /** null = not assessed */
        public ?RiskLevel $riskLevel = null,
        /** @var array{applied: string|null, originalHotelTier: string, hotelTier: string, originalCityCount: int, cityCount: int}|null */
        public ?array $budgetFit = null,
    ) {}

    /** @param  array{applied: string|null, originalHotelTier: string, hotelTier: string, originalCityCount: int, cityCount: int}  $budgetFit */
    public function withBudgetFit(array $budgetFit): self
    {
        return new self($this->region, $this->startDate, $this->endDate, $this->cost, $this->sellingPrice, $this->margin, $this->budget, $this->overBudget, $this->budgetGap, $this->cities, $this->days, $this->riskLevel, $budgetFit);
    }
}
