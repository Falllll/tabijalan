<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Http\Controllers;

use App\Modules\Catalogue\Contracts\CatalogueReader;
use App\Modules\Conditions\Contracts\ConditionsReader;
use App\Modules\Conditions\Contracts\DayConditions;
use App\Modules\Conditions\Http\Requests\ConditionsRequest;
use App\Modules\Conditions\Models\ConditionSync;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

final class ConditionsController
{
    public const string NOTICE = 'Informational only, built from public alert feeds (GDACS), forecasts (Open-Meteo) and demo advisories. Check official advisories before travel.';

    public function __invoke(ConditionsRequest $request, CatalogueReader $catalogue, ConditionsReader $conditions): JsonResponse
    {
        $dates = [];
        for ($day = $request->from(); $day->lessThanOrEqualTo($request->to()); $day = $day->addDay()) {
            $dates[] = $day->toDateString();
        }

        $destinations = [];
        foreach ($catalogue->destinationsInRegion($request->region()) as $destination) {
            $days = $conditions->forDestination($destination, $dates);

            $destinations[] = [
                'destination' => ['slug' => $destination->slug, 'name' => $destination->name, 'timezone' => $destination->timezone],
                'days' => array_values(array_map(fn (DayConditions $day): array => [
                    'date' => $day->date,
                    'riskLevel' => $day->risk?->value,
                    'weather' => $day->weather?->toArray(),
                    'flags' => $day->flagsArray(),
                ], $days)),
            ];
        }

        return new JsonResponse(['data' => [
            'region' => $request->region(),
            'from' => $request->from()->toDateString(),
            'to' => $request->to()->toDateString(),
            'notice' => self::NOTICE,
            'sources' => [
                'weather' => self::source(ConditionSync::WEATHER),
                'hazards' => self::source(ConditionSync::HAZARDS),
            ],
            'destinations' => $destinations,
        ]]);
    }

    /** @return array{asOf: string|null, stale: bool} */
    private static function source(string $feed): array
    {
        $sync = ConditionSync::for($feed);
        $asOf = $sync?->succeeded_at;

        return [
            'asOf' => $asOf?->utc()->format('Y-m-d\TH:i:s\Z'),
            'stale' => $sync === null || $asOf === null || $sync->isFailing() || $asOf->lessThan(CarbonImmutable::now()->subHours(7)),
        ];
    }
}
