<?php

declare(strict_types=1);

namespace App\Modules\Planning\Itinerary;

use App\Modules\Agencies\Enums\Locale;

/**
 * All human-readable plan text. The template writer is the MVP; an LLM writer can replace it later.
 */
interface ItineraryWriter
{
    /** One or two sentences for a day. */
    public function daySummary(DayContext $day, Locale $locale): string;

    /**
     * Title for an item. Keys of $parameters depend on the kind: from/to, city/tier/rooms, name.
     *
     * @param  array<string, string|int>  $parameters
     */
    public function itemTitle(string $kind, array $parameters, Locale $locale): string;

    /**
     * Why a city was chosen.
     *
     * @param  list<string>  $matchedInterests
     * @param  bool  $hazardsAssessed  the alert feed has answered, so "no active alerts" is meaningful
     * @param  array{type: string, level: string}|null  $alert  the highest alert or advisory over the trip dates
     * @return list<string>
     */
    public function cityReasons(array $matchedInterests, bool $inSeason, bool $lowCost, Locale $locale, bool $hazardsAssessed = false, ?array $alert = null): array;
}
