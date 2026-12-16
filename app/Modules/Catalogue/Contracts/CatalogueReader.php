<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Contracts;

/**
 * The only way other modules read the catalogue.
 */
interface CatalogueReader
{
    public function region(string $code): ?RegionData;

    public function airport(string $code): ?AirportData;

    /** @return list<AirportData> ordered by code */
    public function airportsInRegion(string $regionCode): array;

    /** @return list<DestinationData> with attractions, ordered by slug */
    public function destinationsInRegion(string $regionCode): array;

    /** @return list<DestinationData> every destination with attractions, ordered by slug */
    public function allDestinations(): array;
}
