<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Agencies\Enums\Locale;
use App\Modules\Agencies\Enums\Tier;
use App\Modules\Agencies\Models\Agency;
use App\Shared\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Agency>
 */
final class AgencyFactory extends Factory
{
    protected $model = Agency::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'tier' => Tier::Free,
            'base_currency' => Currency::IDR,
            'markup_bps' => 1500,
            'locale' => Locale::English,
        ];
    }
}
