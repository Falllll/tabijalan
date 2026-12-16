<?php

declare(strict_types=1);

namespace App\Modules\Planning\Services;

use App\Modules\Agencies\Models\Agency;
use App\Modules\Planning\Models\Plan;
use App\Shared\Http\MoneyJson;
use Carbon\CarbonImmutable;

/**
 * The same trip starting 3 days earlier ... 3 days later, quoted with current prices.
 * Nothing about the plan is stored (the price simulator may start series for the new dates).
 */
final readonly class PlanAlternatives
{
    public const int SPAN_DAYS = 3;

    public function __construct(private PlanService $plans) {}

    /** @return array<string, mixed> */
    public function for(Plan $plan, Agency $agency): array
    {
        $tomorrow = CarbonImmutable::today()->addDay();
        $rows = [];

        for ($offset = -self::SPAN_DAYS; $offset <= self::SPAN_DAYS; $offset++) {
            $start = $plan->start_date->addDays($offset);
            if ($start->lessThan($tomorrow)) {
                continue;
            }

            $draft = $this->plans->requote($plan, $agency, $start);
            $rows[] = [
                'startDate' => $start->toDateString(),
                'offsetDays' => $offset,
                'isPlanDate' => $offset === 0,
                'cost' => $draft->cost->amount,
                'sellingPrice' => $draft->sellingPrice->amount,
                'margin' => $draft->margin->amount,
                'riskLevel' => $draft->riskLevel?->value,
                'overBudget' => $draft->overBudget,
                'budgetGap' => $draft->budgetGap->amount,
                'budgetFit' => $draft->budgetFit['applied'] ?? null,
                'currency' => $draft->cost->currency,
            ];
        }

        $cheapest = null;
        $bestMargin = null;
        foreach ($rows as $i => $row) {
            if ($cheapest === null || $row['sellingPrice'] < $rows[$cheapest]['sellingPrice']) {
                $cheapest = $i;
            }
            if ($bestMargin === null || $row['margin'] > $rows[$bestMargin]['margin']) {
                $bestMargin = $i;
            }
        }

        return [
            'planId' => $plan->id,
            'planStartDate' => $plan->start_date->toDateString(),
            'planSellingPrice' => MoneyJson::of($plan->selling_price_minor, $plan->currency),
            'alternatives' => array_map(fn (int $i, array $row): array => [
                'startDate' => $row['startDate'],
                'offsetDays' => $row['offsetDays'],
                'isPlanDate' => $row['isPlanDate'],
                'cost' => MoneyJson::of($row['cost'], $row['currency']),
                'sellingPrice' => MoneyJson::of($row['sellingPrice'], $row['currency']),
                'margin' => MoneyJson::of($row['margin'], $row['currency']),
                'riskLevel' => $row['riskLevel'],
                'overBudget' => $row['overBudget'],
                'budgetGap' => MoneyJson::of($row['budgetGap'], $row['currency']),
                'budgetFit' => $row['budgetFit'],
                'cheapest' => $i === $cheapest,
                'bestMargin' => $i === $bestMargin,
                'cheaperThanPlan' => $row['sellingPrice'] < $plan->selling_price_minor,
            ], array_keys($rows), $rows),
        ];
    }
}
