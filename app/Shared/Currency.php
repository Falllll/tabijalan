<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * Currencies the API accepts and returns. JPY and IDR have no minor unit in practice,
 * but every amount is still stored as integer minor units with its currency.
 */
enum Currency: string
{
    case IDR = 'IDR';
    case JPY = 'JPY';
    case USD = 'USD';

    /**
     * Decimal places in one major unit. ISO 4217 lists 2 for IDR, but sen are not used in
     * practice, so this API counts IDR in whole rupiah (exponent 0): 45000000 = Rp45,000,000.
     */
    public function minorUnits(): int
    {
        return match ($this) {
            self::IDR => 0,
            self::JPY => 0,
            self::USD => 2,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
