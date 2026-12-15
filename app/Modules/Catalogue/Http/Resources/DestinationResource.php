<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Resources;

use App\Modules\Catalogue\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Destination */
final class DestinationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'region' => $this->region->code,
            'timezone' => $this->timezone,
            'location' => ['latitude' => $this->latitude, 'longitude' => $this->longitude],
            'airportCode' => $this->airport_code,
            'tags' => $this->tags,
            'bestMonths' => $this->best_months,
        ];
    }
}
