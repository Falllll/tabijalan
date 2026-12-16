<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Resources;

use App\Modules\Catalogue\Models\Attraction;
use App\Modules\Catalogue\Models\Destination;
use App\Shared\Http\MoneyJson;
use App\Shared\PriceTier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Destination */
final class DestinationDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $currency = $this->region->currency;

        $dailyCost = [];
        foreach (PriceTier::cases() as $tier) {
            $dailyCost[$tier->value] = MoneyJson::of($this->daily_cost_minor[$tier->value], $currency);
        }

        $climate = [];
        foreach (range(1, 12) as $month) {
            $climate[] = ['month' => $month, ...$this->climateNormal($month)];
        }

        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'region' => $this->region->code,
            'timezone' => $this->timezone,
            'transportZone' => $this->transport_zone,
            'location' => ['latitude' => $this->latitude, 'longitude' => $this->longitude],
            'airport' => [
                'code' => $this->airport->code,
                'name' => $this->airport->name,
                'isInternational' => $this->airport->is_international,
                'location' => ['latitude' => $this->airport->latitude, 'longitude' => $this->airport->longitude],
            ],
            // Unsplash cover photo with the required attribution; null without UNSPLASH_ACCESS_KEY or before photos:refresh.
            'photo' => $this->photo?->toApi(),
            'tags' => $this->tags,
            'bestMonths' => $this->best_months,
            'dailyCostPerPerson' => $dailyCost,
            'climateNormals' => $climate,
            'attractions' => $this->attractions->map(fn (Attraction $attraction): array => [
                'id' => $attraction->id,
                'name' => $attraction->name,
                'tags' => $attraction->tags,
                'isIndoor' => $attraction->is_indoor,
                'durationMinutes' => $attraction->duration_minutes,
                'ticket' => MoneyJson::of($attraction->ticket_minor, $currency),
            ])->values()->all(),
        ];
    }
}
