<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts;

use App\Shared\Currency;
use App\Shared\PriceTier;
use DateTimeInterface;

/**
 * Prices for one travel date. Implementations must be deterministic for the same inputs
 * so a quote can be explained and reproduced.
 */
interface PriceProvider
{
    /** One-way economy fare per person. */
    public function flight(RoutePoint $from, RoutePoint $to, DateTimeInterface $date): PriceQuote;

    /** Ground or short-hop transport between two cities, per person, in the local currency. */
    public function intercity(RoutePoint $from, RoutePoint $to, DateTimeInterface $date, Currency $localCurrency): PriceQuote;

    /** One night in one room, in the local currency. */
    public function hotelNight(RoutePoint $destination, PriceTier $tier, DateTimeInterface $date, Currency $localCurrency): PriceQuote;
}
