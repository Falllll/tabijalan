<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Simulation;

use App\Modules\Pricing\Contracts\FxConverter;
use App\Modules\Pricing\Models\FxRate;
use App\Shared\Currency;
use App\Shared\Money;
use LogicException;

/**
 * Converts with the latest demo rate per currency, stored against USD. Cross rates go through USD.
 * All arithmetic is bcmath on decimal strings; the result is rounded half-up once.
 */
final class DatabaseFxConverter implements FxConverter
{
    private const int SCALE = 12;

    /** @var array<string, numeric-string> quote currency => latest USD rate */
    private array $usdRates = [];

    public function convert(Money $money, Currency $to): Money
    {
        if ($money->currency === $to) {
            return $money;
        }

        // amount_to = amount_from / 10^e_from * (usd->to / usd->from) * 10^e_to
        $value = bcmul((string) $money->amount, $this->usdRate($to), self::SCALE);
        $value = bcdiv($value, $this->usdRate($money->currency), self::SCALE);
        $value = bcmul($value, bcpow('10', (string) $to->minorUnits(), 0), self::SCALE);
        $value = bcdiv($value, bcpow('10', (string) $money->currency->minorUnits(), 0), self::SCALE);

        return new Money(self::roundHalfUp($value), $to);
    }

    /** @return numeric-string */
    private function usdRate(Currency $currency): string
    {
        if ($currency === Currency::USD) {
            return '1';
        }

        if (! isset($this->usdRates[$currency->value])) {
            $rate = FxRate::query()
                ->where('base', Currency::USD->value)
                ->where('quote', $currency->value)
                ->orderByDesc('date')
                ->first();

            if ($rate === null) {
                throw new LogicException("No FX rate for USD/{$currency->value}. Run the FxRateSeeder.");
            }

            if (! is_numeric($rate->rate) || bccomp($rate->rate, '0', self::SCALE) <= 0) {
                throw new LogicException("FX rate USD/{$currency->value} must be a positive number.");
            }

            $this->usdRates[$currency->value] = $rate->rate;
        }

        return $this->usdRates[$currency->value];
    }

    /** @param  numeric-string  $decimal */
    private static function roundHalfUp(string $decimal): int
    {
        $half = str_starts_with($decimal, '-') ? '-0.5' : '0.5';

        return (int) bcadd($decimal, $half, 0);
    }
}
