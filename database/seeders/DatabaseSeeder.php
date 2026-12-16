<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    /**
     * Seed demo reference data. Agencies are created with `php artisan agency:create`.
     */
    public function run(): void
    {
        $this->call([
            CatalogueSeeder::class,
            FxRateSeeder::class,
            AdvisorySeeder::class,
            PriceHistorySeeder::class,
        ]);
    }
}
