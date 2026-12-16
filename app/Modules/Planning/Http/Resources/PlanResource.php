<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Resources;

use App\Modules\Planning\Models\Plan;
use App\Modules\Planning\Models\PlanDay;
use App\Modules\Planning\Models\PlanItem;
use App\Shared\Http\MoneyJson;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Plan */
final class PlanResource extends JsonResource
{
    public const string RISK_NOTICE = 'Risk levels are informational, built from public alert feeds (GDACS), forecasts (Open-Meteo) and demo advisories. Check official advisories before travel.';

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $currency = $this->currency;
        $gap = $this->over_budget ? $this->selling_price_minor - $this->budget_minor : 0;

        return [
            'id' => $this->id,
            'externalRef' => $this->external_ref,
            'status' => $this->status->value,
            'region' => $this->request['region'] ?? null,
            'origin' => $this->request['origin'] ?? null,
            'locale' => $this->locale->value,
            'startDate' => $this->start_date->toDateString(),
            'endDate' => $this->end_date->toDateString(),
            'travellers' => $this->travellers,
            'pace' => $this->request['pace'] ?? null,
            // The tier the quote uses: budget fitting may have chosen a cheaper one than asked.
            'hotelTier' => $this->budget_fit['hotelTier'] ?? $this->request['hotelTier'] ?? null,
            'interests' => $this->request['interests'] ?? [],
            'currency' => $currency->value,
            'cost' => MoneyJson::of($this->cost_minor, $currency),
            'sellingPrice' => MoneyJson::of($this->selling_price_minor, $currency),
            'margin' => MoneyJson::of($this->margin_minor, $currency),
            'budget' => MoneyJson::of($this->budget_minor, $currency),
            'overBudget' => $this->over_budget,
            'budgetGap' => MoneyJson::of($gap, $currency),
            'budgetFit' => $this->budget_fit,
            'riskLevel' => $this->risk_level,
            'riskNotice' => self::RISK_NOTICE,
            'quoteValidUntil' => self::utc($this->quote_valid_until),
            'createdAt' => $this->created_at === null ? null : self::utc($this->created_at),
            'cities' => array_map(fn (array $city): array => [
                'destination' => ['slug' => $city['slug'], 'name' => $city['name']],
                'days' => $city['days'],
                'score' => $city['score'],
                'reasons' => $city['reasons'],
            ], $this->cities),
            'days' => $this->days->map(fn (PlanDay $day): array => [
                'dayNumber' => $day->day_number,
                'date' => $day->date->toDateString(),
                'destination' => ['slug' => $day->destination_slug, 'name' => $day->destination_name],
                'summary' => $day->summary,
                'riskLevel' => $day->risk_level,
                'weather' => $day->weather,
                'flags' => $day->flags,
                'items' => $day->items->map(fn (PlanItem $item): array => [
                    'position' => $item->position,
                    'kind' => $item->kind->value,
                    'title' => $item->title,
                    'attractionId' => $item->attraction_id,
                    'cost' => MoneyJson::of($item->cost_minor, $item->currency),
                    'priceSource' => $item->price_source,
                ])->values()->all(),
            ])->values()->all(),
        ];
    }

    private static function utc(DateTimeInterface $moment): string
    {
        return (new \DateTimeImmutable('@'.$moment->getTimestamp()))->format('Y-m-d\TH:i:s\Z');
    }
}
