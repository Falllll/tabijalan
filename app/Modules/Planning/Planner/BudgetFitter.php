<?php

declare(strict_types=1);

namespace App\Modules\Planning\Planner;

use App\Shared\PriceTier;

/**
 * DESIGN.md §3 step 6. When the selling price is over budget, try in order:
 *  1. a cheaper hotel tier (one step at a time: luxury → mid → budget), first one that fits wins;
 *  2. one fewer city, at the cheapest tier tried;
 *  3. otherwise keep the plan as asked and flag overBudget with the gap.
 * Never exceeds the budget silently; the response says which step applied.
 */
final readonly class BudgetFitter
{
    public const string TIER_DOWNGRADED = 'hotel_tier_downgraded';

    public const string CITY_DROPPED = 'city_dropped';

    public function __construct(private TripPlanner $planner) {}

    public function plan(PlanInput $input): DraftPlan
    {
        $original = $this->planner->plan($input);
        $originalCities = count($original->cities);

        if (! $original->overBudget) {
            return $original->withBudgetFit(self::fit(null, $input, $input, $originalCities, $originalCities));
        }

        $cheapest = $input;
        foreach (self::cheaperTiers($input->hotelTier) as $tier) {
            $cheapest = $input->withHotelTier($tier);
            $draft = $this->planner->plan($cheapest);

            if (! $draft->overBudget) {
                return $draft->withBudgetFit(self::fit(self::TIER_DOWNGRADED, $input, $cheapest, $originalCities, count($draft->cities)));
            }
        }

        if ($originalCities > 1) {
            $fewer = $cheapest->withMaxCities($originalCities - 1);
            $draft = $this->planner->plan($fewer);

            if (! $draft->overBudget) {
                return $draft->withBudgetFit(self::fit(self::CITY_DROPPED, $input, $fewer, $originalCities, count($draft->cities)));
            }
        }

        return $original->withBudgetFit(self::fit(null, $input, $input, $originalCities, $originalCities));
    }

    /** @return list<PriceTier> cheaper tiers, nearest first */
    private static function cheaperTiers(PriceTier $tier): array
    {
        return match ($tier) {
            PriceTier::Luxury => [PriceTier::Mid, PriceTier::Budget],
            PriceTier::Mid => [PriceTier::Budget],
            PriceTier::Budget => [],
        };
    }

    /** @return array{applied: string|null, originalHotelTier: string, hotelTier: string, originalCityCount: int, cityCount: int} */
    private static function fit(?string $applied, PlanInput $asked, PlanInput $used, int $originalCities, int $cities): array
    {
        return [
            'applied' => $applied,
            'originalHotelTier' => $asked->hotelTier->value,
            'hotelTier' => $used->hotelTier->value,
            'originalCityCount' => $originalCities,
            'cityCount' => $cities,
        ];
    }
}
