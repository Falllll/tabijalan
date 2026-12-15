<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Pricing\Models\FxRate;
use Illuminate\Database\Seeder;

/**
 * DEMO FX RATES: round approximations, not market data. Every rate is quoted against USD.
 */
final class FxRateSeeder extends Seeder
{
    private const string DATE = '2026-12-01';

    /** @var array<string, string> quote => units of quote per 1 USD */
    private const array RATES = [
        'IDR' => '16600',
        'JPY' => '155',
    ];

    public function run(): void
    {
        foreach (self::RATES as $quote => $rate) {
            FxRate::query()->updateOrCreate(
                ['date' => self::DATE, 'base' => 'USD', 'quote' => $quote],
                ['rate' => $rate, 'source' => 'demo'],
            );
        }
    }
}
