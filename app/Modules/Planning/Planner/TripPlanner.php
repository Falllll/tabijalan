<?php

declare(strict_types=1);

namespace App\Modules\Planning\Planner;

use App\Modules\Catalogue\Contracts\AirportData;
use App\Modules\Catalogue\Contracts\AttractionData;
use App\Modules\Catalogue\Contracts\CatalogueReader;
use App\Modules\Catalogue\Contracts\DestinationData;
use App\Modules\Catalogue\Contracts\Tag;
use App\Modules\Planning\Enums\ItemKind;
use App\Modules\Planning\Itinerary\DayContext;
use App\Modules\Planning\Itinerary\ItineraryWriter;
use App\Modules\Pricing\Contracts\FxConverter;
use App\Modules\Pricing\Contracts\PriceProvider;
use App\Modules\Pricing\Contracts\RoutePoint;
use App\Shared\GreatCircle;
use App\Shared\Money;
use App\Shared\Problems\ProblemException;
use LogicException;

/**
 * The deterministic planner (DESIGN.md §3, steps 1-5 and 7, with the M2 limits):
 *
 *  1. candidates: destinations in the region matching at least one interest
 *  2. score 0-85: interest 40 + season fit 20 + cost 25 (weather and risk are not assessed until M3)
 *  3. city count from the pace
 *  4. route: start nearest the arrival airport, then nearest neighbour
 *  5. days: flights, intercity moves, hotel nights, meals, attractions by tag match, free time
 *  7. reasons for every chosen city
 *
 * Budget fitting (step 6) waits for M4: an expensive plan is only flagged overBudget.
 */
final readonly class TripPlanner
{
    private const int INTEREST_POINTS = 40;

    private const int SEASON_POINTS = 20;

    private const int COST_POINTS = 25;

    /** Cost points at or above this count as "lower daily costs" in the reasons. */
    private const int LOW_COST_REASON_THRESHOLD = 20;

    public function __construct(
        private CatalogueReader $catalogue,
        private PriceProvider $prices,
        private FxConverter $fx,
        private ItineraryWriter $writer,
    ) {}

    public function plan(PlanInput $input): DraftPlan
    {
        $region = $this->catalogue->region($input->regionCode)
            ?? throw new LogicException("Region {$input->regionCode} passed validation but does not exist.");
        $origin = $this->catalogue->airport($input->originCode)
            ?? throw new LogicException("Airport {$input->originCode} passed validation but does not exist.");

        $cities = $this->chooseCities($input);
        $route = $this->orderRoute($cities, $origin);
        $days = $this->buildDays($input, $route, $origin);

        $currency = $input->budget->currency;
        $cost = Money::zero($currency);
        foreach ($days as $day) {
            foreach ($day->items as $item) {
                $cost = $cost->plus($item->cost);
            }
        }

        $sellingPrice = $cost->timesBasisPoints(10000 + $input->markupBps);
        $overBudget = $sellingPrice->isGreaterThan($input->budget);

        return new DraftPlan(
            region: $region,
            startDate: $input->startDate,
            endDate: $input->startDate->addDays($input->days - 1),
            cost: $cost,
            sellingPrice: $sellingPrice,
            margin: $sellingPrice->minus($cost),
            budget: $input->budget,
            overBudget: $overBudget,
            budgetGap: $overBudget ? $sellingPrice->minus($input->budget) : Money::zero($currency),
            cities: $route,
            days: $days,
        );
    }

    /**
     * Steps 1-3 and 7: score candidates and keep the best, each with a share of the days.
     *
     * @return list<CityChoice> in score order
     */
    private function chooseCities(PlanInput $input): array
    {
        $candidates = array_values(array_filter(
            $this->catalogue->destinationsInRegion($input->regionCode),
            fn (DestinationData $destination): bool => $this->matchedInterests($destination, $input->interests) !== [],
        ));

        if ($candidates === []) {
            throw new ProblemException(
                422,
                'no-matching-destinations',
                'No destination matches these interests.',
                "No destination in {$input->regionCode} matches any of the requested interests.",
            );
        }

        $dailyCosts = array_map(fn (DestinationData $d): int => $d->dailyCost($input->hotelTier), $candidates);
        $cheapest = min($dailyCosts);
        $dearest = max($dailyCosts);
        $tripMonths = $this->tripMonths($input);

        $scored = [];
        foreach ($candidates as $destination) {
            $matched = $this->matchedInterests($destination, $input->interests);
            $interestPoints = Money::divideRoundHalfUp(self::INTEREST_POINTS * count($matched), count($input->interests));

            $daysInSeason = 0;
            foreach ($tripMonths as $month) {
                $daysInSeason += in_array($month, $destination->bestMonths, true) ? 1 : 0;
            }
            $seasonPoints = Money::divideRoundHalfUp(self::SEASON_POINTS * $daysInSeason, $input->days);

            $costPoints = $dearest === $cheapest
                ? self::COST_POINTS
                : Money::divideRoundHalfUp(self::COST_POINTS * ($dearest - $destination->dailyCost($input->hotelTier)), $dearest - $cheapest);

            $scored[] = [
                'destination' => $destination,
                'score' => $interestPoints + $seasonPoints + $costPoints,
                'reasons' => $this->writer->cityReasons(
                    array_map(fn (Tag $tag): string => $tag->value, $matched),
                    $seasonPoints > 0,
                    $costPoints >= self::LOW_COST_REASON_THRESHOLD,
                    $input->locale,
                ),
            ];
        }

        // Highest score first; slug breaks ties so the choice never depends on row order.
        usort($scored, fn (array $a, array $b): int => [$b['score'], $a['destination']->slug] <=> [$a['score'], $b['destination']->slug]);

        $chosen = array_slice($scored, 0, min(count($scored), $input->pace->cityCount($input->days)));
        $count = count($chosen);
        $baseDays = intdiv($input->days, $count);
        $extraDays = $input->days % $count;

        $cities = [];
        foreach ($chosen as $index => $row) {
            // Extra days go to the best-scoring cities.
            $cities[] = new CityChoice($row['destination'], $row['score'], $baseDays + ($index < $extraDays ? 1 : 0), $row['reasons']);
        }

        return $cities;
    }

    /**
     * Step 4: the arrival airport is the chosen cities' airport nearest the origin; the route starts at
     * the city nearest that airport and continues to the nearest unvisited city.
     *
     * @param  list<CityChoice>  $cities
     * @return list<CityChoice>
     */
    private function orderRoute(array $cities, AirportData $origin): array
    {
        $arrival = $this->nearestAirport($cities, $origin);
        $remaining = $cities;
        $route = [];
        [$latitude, $longitude] = [$arrival->latitude, $arrival->longitude];

        while ($remaining !== []) {
            $nearestKey = array_key_first($remaining);
            foreach ($remaining as $key => $city) {
                $distance = $this->km($latitude, $longitude, $city->destination->latitude, $city->destination->longitude);
                $best = $this->km($latitude, $longitude, $remaining[$nearestKey]->destination->latitude, $remaining[$nearestKey]->destination->longitude);
                if ($distance < $best) {
                    $nearestKey = $key;
                }
            }

            $next = $remaining[$nearestKey];
            unset($remaining[$nearestKey]);
            $route[] = $next;
            [$latitude, $longitude] = [$next->destination->latitude, $next->destination->longitude];
        }

        return $route;
    }

    /**
     * Step 5.
     *
     * @param  list<CityChoice>  $route
     * @return list<DraftDay>
     */
    private function buildDays(PlanInput $input, array $route, AirportData $origin): array
    {
        $currency = $input->budget->currency;
        $rooms = intdiv($input->travellers + 1, 2);
        $originPoint = new RoutePoint($origin->code, $origin->regionCode, $origin->latitude, $origin->longitude);
        $arrivalAirport = $this->nearestAirport($route, $origin);

        $schedule = [];
        foreach ($route as $city) {
            for ($i = 0; $i < $city->days; $i++) {
                $schedule[] = $city->destination;
            }
        }

        $usedAttractions = [];
        $days = [];
        $previous = null;

        foreach ($schedule as $index => $destination) {
            $date = $input->startDate->addDays($index);
            $isFirst = $index === 0;
            $isLast = $index === count($schedule) - 1;
            $isMove = $previous !== null && $previous->id !== $destination->id;
            $cityPoint = new RoutePoint($destination->slug, $destination->regionCode, $destination->latitude, $destination->longitude);
            $items = [];

            if ($isFirst && $arrivalAirport->code !== $origin->code) {
                $quote = $this->prices->flight($originPoint, self::airportPoint($arrivalAirport), $date);
                $items[] = $this->item(ItemKind::Flight, ['from' => $origin->code, 'to' => $arrivalAirport->code], $quote->price->times($input->travellers), $input);
            }

            if ($isMove) {
                $from = new RoutePoint($previous->slug, $previous->regionCode, $previous->latitude, $previous->longitude);
                $quote = $this->prices->intercity($from, $cityPoint, $date, $destination->currency);
                $items[] = $this->item(ItemKind::Transport, ['from' => $previous->name, 'to' => $destination->name], $quote->price->times($input->travellers), $input);
            }

            $wanted = $input->pace->attractionsPerDay() - ($isFirst || $isLast || $isMove ? 1 : 0);
            $attractions = $this->pickAttractions($destination, $input->interests, max(1, $wanted), $usedAttractions);
            foreach ($attractions as $attraction) {
                $usedAttractions[$attraction->id] = true;
                $ticket = (new Money($attraction->ticketMinor, $destination->currency))->times($input->travellers);
                $items[] = $this->item(ItemKind::Attraction, ['name' => $attraction->name], $ticket, $input, $attraction->id);
            }

            $hasFreeTime = count($attractions) < max(1, $wanted);
            if ($hasFreeTime) {
                $items[] = $this->item(ItemKind::FreeTime, ['city' => $destination->name], Money::zero($currency), $input);
            }

            $meals = (new Money($destination->dailyCost($input->hotelTier), $destination->currency))->times($input->travellers);
            $items[] = $this->item(ItemKind::Meal, ['city' => $destination->name], $meals, $input);

            if (! $isLast) {
                $quote = $this->prices->hotelNight($cityPoint, $input->hotelTier, $date, $destination->currency);
                $items[] = $this->item(ItemKind::Hotel, ['city' => $destination->name, 'tier' => $input->hotelTier->value, 'rooms' => $rooms], $quote->price->times($rooms), $input);
            }

            if ($isLast && $destination->airport->code !== $origin->code) {
                $quote = $this->prices->flight(self::airportPoint($destination->airport), $originPoint, $date);
                $items[] = $this->item(ItemKind::Flight, ['from' => $destination->airport->code, 'to' => $origin->code], $quote->price->times($input->travellers), $input);
            }

            $kind = match (true) {
                $isFirst && $isLast => DayContext::SINGLE,
                $isFirst => DayContext::ARRIVAL,
                $isLast => DayContext::DEPARTURE,
                $isMove => DayContext::MOVE,
                default => DayContext::STAY,
            };

            $summary = $this->writer->daySummary(new DayContext(
                $kind,
                $destination->name,
                $isMove ? $previous->name : null,
                array_map(fn (AttractionData $a): string => $a->name, $attractions),
                $hasFreeTime,
            ), $input->locale);

            $days[] = new DraftDay($index + 1, $date, $destination, $summary, $items);
            $previous = $destination;
        }

        return $days;
    }

    /**
     * Unused attractions with at least one matching tag, best match first (then by name).
     *
     * @param  list<Tag>  $interests
     * @param  array<string, true>  $used
     * @return list<AttractionData>
     */
    private function pickAttractions(DestinationData $destination, array $interests, int $count, array $used): array
    {
        $matching = [];
        foreach ($destination->attractions as $attraction) {
            $matches = count(array_intersect(
                array_map(fn (Tag $t): string => $t->value, $attraction->tags),
                array_map(fn (Tag $t): string => $t->value, $interests),
            ));

            if ($matches > 0 && ! isset($used[$attraction->id])) {
                $matching[] = ['attraction' => $attraction, 'matches' => $matches];
            }
        }

        usort($matching, fn (array $a, array $b): int => [$b['matches'], $a['attraction']->name] <=> [$a['matches'], $b['attraction']->name]);

        return array_map(fn (array $row): AttractionData => $row['attraction'], array_slice($matching, 0, $count));
    }

    /** @param  array<string, string|int>  $parameters */
    private function item(ItemKind $kind, array $parameters, Money $cost, PlanInput $input, ?string $attractionId = null): DraftItem
    {
        return new DraftItem(
            $kind,
            $this->writer->itemTitle($kind->value, $parameters, $input->locale),
            $this->fx->convert($cost, $input->budget->currency),
            $attractionId,
        );
    }

    /**
     * @param  list<Tag>  $interests
     * @return list<Tag>
     */
    private function matchedInterests(DestinationData $destination, array $interests): array
    {
        return array_values(array_filter($interests, fn (Tag $tag): bool => $destination->hasTag($tag)));
    }

    /** @return list<int> the month (1-12) of every trip day */
    private function tripMonths(PlanInput $input): array
    {
        $months = [];
        for ($i = 0; $i < $input->days; $i++) {
            $months[] = $input->startDate->addDays($i)->month;
        }

        return $months;
    }

    /** @param  list<CityChoice>  $route */
    private function nearestAirport(array $route, AirportData $origin): AirportData
    {
        $airports = array_map(fn (CityChoice $c): AirportData => $c->destination->airport, $route);
        usort($airports, fn (AirportData $a, AirportData $b): int => [$this->km($origin->latitude, $origin->longitude, $a->latitude, $a->longitude), $a->code]
            <=> [$this->km($origin->latitude, $origin->longitude, $b->latitude, $b->longitude), $b->code]);

        return $airports[0] ?? throw new LogicException('A route needs at least one city.');
    }

    private static function airportPoint(AirportData $airport): RoutePoint
    {
        return new RoutePoint($airport->code, $airport->regionCode, $airport->latitude, $airport->longitude);
    }

    private function km(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        return GreatCircle::distanceKm($lat1, $lon1, $lat2, $lon2);
    }
}
