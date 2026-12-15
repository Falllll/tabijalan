<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Resources;

use App\Shared\Currency;

/**
 * The one money shape in every response: integer minor units, ISO currency, and an honest label.
 * Catalogue prices are approximate demo data, so they are marked "simulated" like every other price.
 */
final class MoneyJson
{
    /** @return array{amount: int, currency: string, priceSource: string} */
    public static function of(int $amount, Currency $currency): array
    {
        return ['amount' => $amount, 'currency' => $currency->value, 'priceSource' => 'simulated'];
    }
}
