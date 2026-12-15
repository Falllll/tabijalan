<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts;

use App\Shared\Currency;
use App\Shared\Money;

interface FxConverter
{
    /** Convert with the latest known rate, rounding half-up once to the target's minor units. */
    public function convert(Money $money, Currency $to): Money;
}
