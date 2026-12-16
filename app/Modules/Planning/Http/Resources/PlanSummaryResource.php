<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Resources;

use App\Modules\Planning\Models\Plan;
use App\Shared\Http\MoneyJson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A plan in a list: totals and status, without days and items.
 *
 * @mixin Plan
 */
final class PlanSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'externalRef' => $this->external_ref,
            'status' => $this->status->value,
            'region' => $this->request['region'] ?? null,
            'startDate' => $this->start_date->toDateString(),
            'endDate' => $this->end_date->toDateString(),
            'travellers' => $this->travellers,
            'sellingPrice' => MoneyJson::of($this->selling_price_minor, $this->currency),
            'margin' => MoneyJson::of($this->margin_minor, $this->currency),
            'overBudget' => $this->over_budget,
            'riskLevel' => $this->risk_level,
            'quoteValidUntil' => $this->quote_valid_until->utc()->format('Y-m-d\TH:i:s\Z'),
            'createdAt' => $this->created_at?->utc()->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
