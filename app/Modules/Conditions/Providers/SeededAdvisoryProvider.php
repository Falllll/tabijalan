<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Providers;

use App\Modules\Conditions\Contracts\AdvisoryData;
use App\Modules\Conditions\Contracts\AdvisoryProvider;
use App\Modules\Conditions\Models\Advisory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Protest and closure advisories from the seeded `advisories` table (demo data until a real feed).
 */
final class SeededAdvisoryProvider implements AdvisoryProvider
{
    public function activeBetween(string $regionCode, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $regionId = DB::table('regions')->where('code', $regionCode)->value('id');
        if (! is_string($regionId)) {
            return [];
        }

        return array_values(Advisory::query()
            ->where('region_id', $regionId)
            ->where('starts_at', '<=', $to->utc())
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $from->utc()))
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Advisory $advisory): AdvisoryData => new AdvisoryData(
                id: $advisory->id,
                regionCode: $regionCode,
                destinationId: $advisory->destination_id,
                type: $advisory->type,
                level: $advisory->level,
                title: $advisory->title,
                latitude: $advisory->latitude,
                longitude: $advisory->longitude,
                radiusKm: $advisory->radius_km,
                startsAt: $advisory->starts_at,
                endsAt: $advisory->ends_at,
                sourceNote: $advisory->source_note,
                updatedAt: $advisory->updated_at ?? $advisory->starts_at,
            ))
            ->all());
    }
}
