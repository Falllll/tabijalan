<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Simulation;

use App\Modules\Pricing\Contracts\PriceProvider;
use App\Modules\Pricing\Contracts\PriceQuote;
use App\Modules\Pricing\Contracts\RoutePoint;
use App\Shared\Currency;
use App\Shared\GreatCircle;
use App\Shared\Money;
use App\Shared\PriceTier;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Simulated prices. Deterministic: every random-looking factor comes from a SHA-256 hash of the
 * route key and date, never from rand(), so the same request always gets the same price.
 * Formula: base (+ per-km rate × great-circle distance) × season × daily jitter (±10%).
 *
 * With a PriceHistory (the app binding) the quote is the latest stored point of the route's series:
 * the formula price is the series' base, moved by the hourly simulator (random walk + days-to-
 * departure curve). The first quote of a route and date starts its series.
 */
final class DummyPriceProvider implements PriceProvider
{
    /** Flights are quoted in USD cents: base + per-km rate. */
    private const int FLIGHT_BASE_CENTS = 4000;

    /** Tenths of a US cent per km (55 = 5.5 cents/km). */
    private const int FLIGHT_TENTH_CENTS_PER_KM = 55;

    /** @var array<string, array{0: int, 1: int}> currency => [base, per km], per person, minor units */
    private const array INTERCITY = [
        'JPY' => [2000, 30],
        'IDR' => [50000, 700],
        'USD' => [1000, 15],
    ];

    /** @var array<string, array<string, int>> currency => tier => nightly room rate, minor units */
    private const array HOTEL = [
        'JPY' => ['budget' => 9000, 'mid' => 20000, 'luxury' => 55000],
        'IDR' => ['budget' => 350000, 'mid' => 900000, 'luxury' => 3000000],
        'USD' => ['budget' => 6000, 'mid' => 15000, 'luxury' => 40000],
    ];

    public function __construct(
        private readonly Seasonality $seasonality,
        private readonly ?PriceHistory $history = null,
    ) {}

    public function flight(RoutePoint $from, RoutePoint $to, DateTimeInterface $date): PriceQuote
    {
        $routeKey = "flight:{$from->key}-{$to->key}";
        $base = self::FLIGHT_BASE_CENTS + Money::divideRoundHalfUp(self::distanceKm($from, $to) * self::FLIGHT_TENTH_CENTS_PER_KM, 10);
        $season = max(
            $this->seasonality->multiplierBps($from->regionCode, $date),
            $this->seasonality->multiplierBps($to->regionCode, $date),
        );

        return $this->quote($routeKey, new Money($base, Currency::USD), $season, $date);
    }

    public function intercity(RoutePoint $from, RoutePoint $to, DateTimeInterface $date, Currency $localCurrency): PriceQuote
    {
        [$base, $perKm] = self::INTERCITY[$localCurrency->value];
        $routeKey = "transport:{$from->key}-{$to->key}";
        $amount = $base + self::distanceKm($from, $to) * $perKm;

        return $this->quote($routeKey, new Money($amount, $localCurrency), $this->seasonality->multiplierBps($to->regionCode, $date), $date);
    }

    public function hotelNight(RoutePoint $destination, PriceTier $tier, DateTimeInterface $date, Currency $localCurrency): PriceQuote
    {
        $routeKey = "hotel:{$destination->key}:{$tier->value}";

        // A stable per-destination price level (85%-130%), so some cities are dearer than others.
        $cityLevelBps = 8500 + self::hashInt('hotel-level:'.$destination->key) % 4501;
        $base = (new Money(self::HOTEL[$localCurrency->value][$tier->value], $localCurrency))->timesBasisPoints($cityLevelBps);

        return $this->quote($routeKey, $base, $this->seasonality->multiplierBps($destination->regionCode, $date), $date);
    }

    private function quote(string $routeKey, Money $base, int $seasonBps, DateTimeInterface $date): PriceQuote
    {
        $jitterBps = 9000 + self::hashInt($routeKey.'|'.$date->format('Y-m-d')) % 2001;

        $formula = $base->timesBasisPoints($seasonBps)->timesBasisPoints($jitterBps);

        if ($this->history === null) {
            return new PriceQuote($routeKey, $formula);
        }

        return new PriceQuote($routeKey, $this->history->current($routeKey, CarbonImmutable::parse($date->format('Y-m-d'), 'UTC'), $formula));
    }

    private static function distanceKm(RoutePoint $from, RoutePoint $to): int
    {
        return (int) round(GreatCircle::distanceKm($from->latitude, $from->longitude, $to->latitude, $to->longitude));
    }

    /** First 32 bits of SHA-256 as a non-negative int. */
    private static function hashInt(string $input): int
    {
        return (int) hexdec(substr(hash('sha256', $input), 0, 8));
    }
}
