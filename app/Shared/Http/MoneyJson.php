<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Currency;
use App\Shared\Money;

/**
 * The one money shape in every response: integer minor units, ISO currency, and an honest label.
 * Every price in this API is simulated or approximate demo data, so every one says so.
 */
final class MoneyJson
{
    /** @return array{amount: int, currency: string, priceSource: string} */
    public static function of(int $amount, Currency $currency): array
    {
        return ['amount' => $amount, 'currency' => $currency->value, 'priceSource' => 'simulated'];
    }

    /** @return array{amount: int, currency: string, priceSource: string} */
    public static function money(Money $money): array
    {
        return self::of($money->amount, $money->currency);
    }
}
