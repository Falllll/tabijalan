<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Services;

use App\Modules\Catalogue\Contracts\DestinationData;
use App\Modules\Conditions\Contracts\AdvisoryData;
use App\Modules\Conditions\Contracts\AdvisoryProvider;
use App\Modules\Conditions\Contracts\BoundingBox;
use App\Modules\Conditions\Contracts\ConditionFlag;
use App\Modules\Conditions\Contracts\ConditionsReader;
use App\Modules\Conditions\Contracts\DayConditions;
use App\Modules\Conditions\Contracts\RiskLevel;
use App\Modules\Conditions\Contracts\WeatherProvider;
use App\Modules\Conditions\Contracts\WeatherSnapshot;
use App\Modules\Conditions\Models\ConditionSync;
use App\Modules\Conditions\Models\HazardAlert;
use App\Modules\Conditions\Models\WeatherForecast;
use App\Shared\GreatCircle;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Config;

/**
 * Day risk (logged in DECISIONS.md):
 *  - an alert or advisory counts when it is "near" (great-circle distance <= its radius; SQL box
 *    prefilter first) and active on that local day (starts_at <= end of day, ends_at null or >= start);
 *  - any red nearby -> high; any orange -> medium; otherwise low;
 *  - weather alone raises low to medium: precipitation probability >= 80 or a thunderstorm code (95-99);
 *  - not assessed (null + conditions_unavailable) when the hazard feed never answered, or when a day
 *    inside the 16-day forecast window has no stored forecast.
 */
final readonly class StoredConditionsReader implements ConditionsReader
{
    public const int HEAVY_RAIN_PROBABILITY = 80;

    public function __construct(private AdvisoryProvider $advisories) {}

    public function hazardsAssessed(): bool
    {
        return ConditionSync::for(ConditionSync::HAZARDS)?->succeeded_at !== null;
    }

    public function forDestination(DestinationData $destination, array $dates): array
    {
        if ($dates === []) {
            return [];
        }

        $sorted = $dates;
        sort($sorted);
        $zone = $destination->timezone;
        $rangeStart = self::dayStart($sorted[0], $zone);
        $rangeEnd = self::dayEnd($sorted[count($sorted) - 1], $zone);

        $hazardSync = ConditionSync::for(ConditionSync::HAZARDS);
        $hazardsAsOf = $hazardSync?->succeeded_at;
        $hazardsStale = $hazardSync !== null && $hazardsAsOf !== null && ($hazardSync->isFailing()
            || $hazardsAsOf->lessThan(CarbonImmutable::now()->subMinutes(self::configInt('conditions.hazards_stale_after_minutes', 90))));

        $alerts = $hazardsAsOf === null ? [] : $this->nearbyAlerts($destination, $rangeStart, $rangeEnd);
        $advisories = $this->nearbyAdvisories($destination, $rangeStart, $rangeEnd);
        $weather = $this->weather($destination, $sorted);

        $today = CarbonImmutable::now($zone)->toDateString();
        $windowEnd = CarbonImmutable::now($zone)->addDays(WeatherProvider::MAX_FORECAST_DAYS - 1)->toDateString();

        $result = [];
        foreach ($dates as $date) {
            $dayStart = self::dayStart($date, $zone);
            $dayEnd = self::dayEnd($date, $zone);
            $flags = [];

            foreach ($alerts as [$alert, $km]) {
                if ($alert->starts_at->lessThanOrEqualTo($dayEnd) && ($alert->ends_at === null || $alert->ends_at->greaterThanOrEqualTo($dayStart))) {
                    $flags[] = new ConditionFlag($alert->type, $alert->level, $alert->title, $alert->source, $alert->url, $km, $hazardsAsOf, $hazardsStale, true);
                }
            }

            foreach ($advisories as [$advisory, $km]) {
                if ($advisory->startsAt->lessThanOrEqualTo($dayEnd) && ($advisory->endsAt === null || $advisory->endsAt->greaterThanOrEqualTo($dayStart))) {
                    $flags[] = new ConditionFlag($advisory->type, $advisory->level, $advisory->title, 'advisory', null, $km, $advisory->updatedAt, false, true);
                }
            }

            $snapshot = $weather[$date] ?? null;
            $inForecastWindow = $date >= $today && $date <= $windowEnd;
            $assessed = $hazardsAsOf !== null && ($snapshot !== null || ! $inForecastWindow);

            $risk = null;
            if ($assessed) {
                $risk = RiskLevel::Low;
                foreach ($flags as $flag) {
                    if ($flag->level !== null) {
                        $risk = RiskLevel::highest($risk, $flag->level->risk());
                    }
                }
            }

            if ($snapshot !== null) {
                if (($snapshot->precipitationProbability ?? 0) >= self::HEAVY_RAIN_PROBABILITY) {
                    $flags[] = new ConditionFlag('heavy_rain', null, "Heavy rain likely ({$snapshot->precipitationProbability}% chance).", 'open-meteo', null, null, $snapshot->asOf, $snapshot->stale);
                }
                if ($snapshot->isThunderstorm()) {
                    $flags[] = new ConditionFlag('thunderstorm', null, 'Thunderstorms forecast.', 'open-meteo', null, null, $snapshot->asOf, $snapshot->stale);
                }
                $weatherRaises = ($snapshot->precipitationProbability ?? 0) >= self::HEAVY_RAIN_PROBABILITY || $snapshot->isThunderstorm();
                if ($risk === RiskLevel::Low && $weatherRaises) {
                    $risk = RiskLevel::Medium;
                }
            }

            if (! $assessed) {
                $flags[] = new ConditionFlag(
                    ConditionFlag::TYPE_UNAVAILABLE,
                    null,
                    $hazardsAsOf === null
                        ? 'Hazard alerts have not been loaded yet, so risk is not assessed. Check official advisories.'
                        : 'No stored weather forecast for this day yet, so risk is not assessed. Check official advisories.',
                    null, null, null, null,
                );
            }

            usort($flags, fn (ConditionFlag $a, ConditionFlag $b): int => [($b->level?->rank() ?? -1), $a->distanceKm ?? 0.0, $a->title]
                <=> [($a->level?->rank() ?? -1), $b->distanceKm ?? 0.0, $b->title]);

            $result[$date] = new DayConditions($date, $snapshot, $risk, $flags);
        }

        return $result;
    }

    /** @return list<array{0: HazardAlert, 1: float}> alerts near the destination, with their distance */
    private function nearbyAlerts(DestinationData $destination, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $box = BoundingBox::around($destination->latitude, $destination->longitude, HazardAlert::MAX_RADIUS_KM);

        $candidates = HazardAlert::query()
            ->whereBetween('latitude', [$box->south, $box->north])
            ->whereBetween('longitude', [$box->west, $box->east])
            ->where('starts_at', '<=', $to)
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $from))
            ->get();

        $near = [];
        foreach ($candidates as $alert) {
            if ($alert->latitude === null || $alert->longitude === null) {
                continue;
            }

            $km = GreatCircle::distanceKm($destination->latitude, $destination->longitude, $alert->latitude, $alert->longitude);
            if ($km <= $alert->affected_radius_km) {
                $near[] = [$alert, $km];
            }
        }

        return $near;
    }

    /** @return list<array{0: AdvisoryData, 1: float|null}> */
    private function nearbyAdvisories(DestinationData $destination, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $near = [];
        foreach ($this->advisories->activeBetween($destination->regionCode, $from, $to) as $advisory) {
            $km = $advisory->latitude !== null && $advisory->longitude !== null
                ? GreatCircle::distanceKm($destination->latitude, $destination->longitude, $advisory->latitude, $advisory->longitude)
                : null;

            $applies = match (true) {
                $advisory->destinationId === $destination->id => true,
                $km !== null => $km <= $advisory->radiusKm,
                // No destination and no point: a region-wide advisory.
                default => $advisory->destinationId === null,
            };

            if ($applies) {
                $near[] = [$advisory, $km];
            }
        }

        return $near;
    }

    /**
     * @param  list<string>  $dates
     * @return array<string, WeatherSnapshot>
     */
    private function weather(DestinationData $destination, array $dates): array
    {
        $staleBefore = CarbonImmutable::now()->subHours(self::configInt('conditions.weather_stale_after_hours', 7));
        $snapshots = [];

        $rows = WeatherForecast::query()
            ->where('destination_id', $destination->id)
            ->whereBetween('date', [$dates[0], $dates[count($dates) - 1]])
            ->get();

        foreach ($rows as $row) {
            $date = $row->date->toDateString();
            $snapshots[$date] = new WeatherSnapshot(
                $date,
                $row->temp_max_c,
                $row->temp_min_c,
                $row->precip_probability,
                $row->weather_code,
                $row->fetched_at,
                $row->stale || $row->fetched_at->lessThan($staleBefore),
            );
        }

        return $snapshots;
    }

    private static function dayStart(string $date, string $zone): CarbonImmutable
    {
        return CarbonImmutable::parse($date, $zone)->startOfDay()->utc();
    }

    private static function dayEnd(string $date, string $zone): CarbonImmutable
    {
        return CarbonImmutable::parse($date, $zone)->endOfDay()->utc();
    }

    private static function configInt(string $key, int $default): int
    {
        $value = Config::get($key, $default);

        return is_int($value) ? $value : $default;
    }
}
