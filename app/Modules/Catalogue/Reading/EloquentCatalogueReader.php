<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Reading;

use App\Modules\Catalogue\Contracts\AirportData;
use App\Modules\Catalogue\Contracts\AttractionData;
use App\Modules\Catalogue\Contracts\CatalogueReader;
use App\Modules\Catalogue\Contracts\DestinationData;
use App\Modules\Catalogue\Contracts\RegionData;
use App\Modules\Catalogue\Contracts\Tag;
use App\Modules\Catalogue\Models\Airport;
use App\Modules\Catalogue\Models\Attraction;
use App\Modules\Catalogue\Models\Destination;
use App\Modules\Catalogue\Models\Region;

final class EloquentCatalogueReader implements CatalogueReader
{
    public function region(string $code): ?RegionData
    {
        $region = Region::query()->where('code', $code)->first();

        return $region === null ? null : new RegionData($region->id, $region->code, $region->name, $region->currency);
    }

    public function airport(string $code): ?AirportData
    {
        $airport = Airport::query()->with('region')->where('code', $code)->first();

        return $airport === null ? null : self::airportData($airport);
    }

    public function airportsInRegion(string $regionCode): array
    {
        return array_values(Airport::query()
            ->with('region')
            ->whereHas('region', fn ($query) => $query->where('code', $regionCode))
            ->orderBy('code')
            ->get()
            ->map(fn (Airport $airport): AirportData => self::airportData($airport))
            ->all());
    }

    public function destinationsInRegion(string $regionCode): array
    {
        return $this->destinations($regionCode);
    }

    public function allDestinations(): array
    {
        return $this->destinations(null);
    }

    /** @return list<DestinationData> */
    private function destinations(?string $regionCode): array
    {
        return array_values(Destination::query()
            ->with(['region', 'airport.region', 'attractions' => fn ($query) => $query->orderBy('name')])
            ->when($regionCode !== null, fn ($query) => $query->whereHas('region', fn ($q) => $q->where('code', $regionCode)))
            ->orderBy('slug')
            ->get()
            ->map(fn (Destination $destination): DestinationData => new DestinationData(
                id: $destination->id,
                slug: $destination->slug,
                name: $destination->name,
                regionCode: $destination->region->code,
                currency: $destination->region->currency,
                timezone: $destination->timezone,
                latitude: $destination->latitude,
                longitude: $destination->longitude,
                airport: self::airportData($destination->airport),
                tags: self::tags($destination->tags),
                bestMonths: array_map(intval(...), $destination->best_months),
                dailyCostMinor: $destination->daily_cost_minor,
                attractions: array_values($destination->attractions->map(fn (Attraction $attraction): AttractionData => new AttractionData(
                    id: $attraction->id,
                    name: $attraction->name,
                    tags: self::tags($attraction->tags),
                    isIndoor: $attraction->is_indoor,
                    durationMinutes: $attraction->duration_minutes,
                    ticketMinor: $attraction->ticket_minor,
                ))->all()),
                transportZone: $destination->transport_zone,
                rainyDaysByMonth: array_map(fn (int $month): int => $destination->climateNormal($month)['rainyDays'], array_combine(range(1, 12), range(1, 12))),
            ))
            ->all());
    }

    private static function airportData(Airport $airport): AirportData
    {
        return new AirportData($airport->code, $airport->name, $airport->region->code, $airport->latitude, $airport->longitude, $airport->is_international, $airport->transport_zone);
    }

    /**
     * @param  list<string>  $values
     * @return list<Tag>
     */
    private static function tags(array $values): array
    {
        return array_values(array_filter(array_map(Tag::tryFrom(...), $values)));
    }
}
