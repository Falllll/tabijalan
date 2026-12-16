<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalogue\Models\Destination;
use App\Modules\Catalogue\Models\Region;
use App\Modules\Conditions\Models\Advisory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Clearly fictional demo advisories (titles start with "DEMO:"), dated relative to the day the
 * seeder runs so a demo always has something to show. Not real events.
 * Idempotent: rows are matched on their title.
 */
final class AdvisorySeeder extends Seeder
{
    public function run(): void
    {
        $today = CarbonImmutable::today('UTC');

        $rows = [
            ['region' => 'JP', 'destination' => 'kyoto', 'type' => 'closure', 'level' => 'orange',
                'title' => 'DEMO: Fictional partial closure of central Kyoto streets for a festival',
                'lat' => 35.003700, 'lng' => 135.778700, 'radius' => 5, 'from' => 20, 'days' => 3],
            ['region' => 'JP', 'destination' => null, 'type' => 'closure', 'level' => 'green',
                'title' => 'DEMO: Fictional rail maintenance with minor delays near Tokyo Station',
                'lat' => 35.681200, 'lng' => 139.767100, 'radius' => 15, 'from' => 5, 'days' => 10],
            ['region' => 'ID', 'destination' => 'jakarta', 'type' => 'protest', 'level' => 'orange',
                'title' => 'DEMO: Fictional demonstration expected around Monas, central Jakarta',
                'lat' => -6.175400, 'lng' => 106.827200, 'radius' => 10, 'from' => 12, 'days' => 2],
            ['region' => 'ID', 'destination' => 'ubud', 'type' => 'closure', 'level' => 'red',
                'title' => 'DEMO: Fictional temple ceremony closing roads around Ubud',
                'lat' => -8.506900, 'lng' => 115.262500, 'radius' => 8, 'from' => 30, 'days' => 1],
        ];

        foreach ($rows as $row) {
            $region = Region::query()->where('code', $row['region'])->firstOrFail();
            $destination = $row['destination'] === null ? null : Destination::query()->where('slug', $row['destination'])->firstOrFail();
            $startsAt = $today->addDays($row['from']);

            $advisory = Advisory::query()->where('title', $row['title'])->first() ?? new Advisory;
            $advisory->forceFill([
                'region_id' => $region->id,
                'destination_id' => $destination?->id,
                'type' => $row['type'],
                'level' => $row['level'],
                'title' => $row['title'],
                'latitude' => $row['lat'],
                'longitude' => $row['lng'],
                'radius_km' => $row['radius'],
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addDays($row['days'])->subSecond(),
                'source_note' => 'Demo data seeded by Tabijalan. Not a real advisory.',
            ])->save();
        }
    }
}
