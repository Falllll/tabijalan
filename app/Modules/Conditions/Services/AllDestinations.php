<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Services;

use App\Modules\Catalogue\Contracts\CatalogueReader;
use App\Modules\Catalogue\Contracts\DestinationData;
use App\Modules\Conditions\Contracts\WatchedDestinations;

/** Default watch list: every catalogue destination (Planning replaces it with saved plans). */
final readonly class AllDestinations implements WatchedDestinations
{
    public function __construct(private CatalogueReader $catalogue) {}

    public function startingWithin(int $days): array
    {
        return $this->ids();
    }

    public function upcoming(): array
    {
        return $this->ids();
    }

    /** @return list<string> */
    private function ids(): array
    {
        return array_map(fn (DestinationData $d): string => $d->id, $this->catalogue->allDestinations());
    }
}
