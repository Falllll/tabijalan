<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalogue\Contracts\Tag;
use App\Modules\Catalogue\Models\Airport;
use App\Modules\Catalogue\Models\Attraction;
use App\Modules\Catalogue\Models\Destination;
use App\Modules\Catalogue\Models\Region;
use App\Shared\Currency;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Approximate demo catalogue: 2 regions, their airports, 12 destinations and their attractions.
 * Idempotent: rows are upserted by code, slug or (destination, name), so it can run again safely.
 */
final class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $regions = $this->seedRegions();
            $this->seedAirports($regions);
            $this->seedDestinations($regions);
        });
    }

    /** @return array<string, Region> keyed by code */
    private function seedRegions(): array
    {
        $rows = [
            ['code' => 'JP', 'name' => 'Japan', 'currency' => Currency::JPY],
            ['code' => 'ID', 'name' => 'Indonesia', 'currency' => Currency::IDR],
        ];

        $regions = [];
        foreach ($rows as $row) {
            $regions[$row['code']] = Region::query()->updateOrCreate(
                ['code' => $row['code']],
                ['name' => $row['name'], 'currency' => $row['currency']],
            );
        }

        return $regions;
    }

    /** @param  array<string, Region>  $regions */
    private function seedAirports(array $regions): void
    {
        /** @var list<array{code: string, name: string, region: string, latitude: float, longitude: float, international: bool, zone: string}> $rows */
        $rows = require __DIR__.'/data/airports.php';

        foreach ($rows as $row) {
            Airport::query()->updateOrCreate(['code' => $row['code']], [
                'name' => $row['name'],
                'region_id' => $regions[$row['region']]->id,
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
                'is_international' => $row['international'],
                'transport_zone' => $row['zone'],
            ]);
        }
    }

    /** @param  array<string, Region>  $regions */
    private function seedDestinations(array $regions): void
    {
        /** @var list<array{slug: string, zone: string, name: string, region: string, timezone: string, latitude: float, longitude: float, airport: string, tags: list<string>, best_months: list<int>, daily_cost_minor: array{budget: int, mid: int, luxury: int}, climate: list<array{0: float, 1: int}>, attractions: list<array{name: string, tags: list<string>, indoor: bool, minutes: int, ticket: int, photo: string}>}> $rows */
        $rows = require __DIR__.'/data/destinations.php';

        foreach ($rows as $row) {
            $this->assertTags($row['slug'], $row['tags']);

            if (count($row['climate']) !== 12) {
                throw new InvalidArgumentException("Destination {$row['slug']} needs 12 months of climate normals.");
            }

            $climate = [];
            foreach ($row['climate'] as $index => [$avgTempC, $rainyDays]) {
                $climate[(string) ($index + 1)] = ['avgTempC' => $avgTempC, 'rainyDays' => $rainyDays];
            }

            $destination = Destination::query()->updateOrCreate(['slug' => $row['slug']], [
                'region_id' => $regions[$row['region']]->id,
                'name' => $row['name'],
                'timezone' => $row['timezone'],
                'latitude' => $row['latitude'],
                'longitude' => $row['longitude'],
                'airport_code' => $row['airport'],
                'transport_zone' => $row['zone'],
                'tags' => $row['tags'],
                'best_months' => $row['best_months'],
                'daily_cost_minor' => $row['daily_cost_minor'],
                'climate_normals' => $climate,
            ]);

            foreach ($row['attractions'] as $attraction) {
                $this->assertTags($attraction['name'], $attraction['tags']);

                Attraction::query()->updateOrCreate(
                    ['destination_id' => $destination->id, 'name' => $attraction['name']],
                    [
                        'tags' => $attraction['tags'],
                        'is_indoor' => $attraction['indoor'],
                        'duration_minutes' => $attraction['minutes'],
                        'ticket_minor' => $attraction['ticket'],
                        'photo_query' => $attraction['photo'],
                    ],
                );
            }
        }
    }

    /** @param  list<string>  $tags */
    private function assertTags(string $owner, array $tags): void
    {
        foreach ($tags as $tag) {
            if (Tag::tryFrom($tag) === null) {
                throw new InvalidArgumentException("Unknown tag \"{$tag}\" on {$owner}.");
            }
        }
    }
}
