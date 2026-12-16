<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Services;

use App\Modules\Catalogue\Contracts\CatalogueReader;
use App\Modules\Catalogue\Contracts\DestinationData;
use App\Modules\Conditions\Contracts\BoundingBox;
use App\Modules\Conditions\Contracts\ConditionsUnavailable;
use App\Modules\Conditions\Contracts\HazardAlertChanged;
use App\Modules\Conditions\Contracts\HazardEvent;
use App\Modules\Conditions\Contracts\HazardProvider;
use App\Modules\Conditions\Contracts\WatchedDestinations;
use App\Modules\Conditions\Models\ConditionSync;
use App\Modules\Conditions\Models\HazardAlert;
use App\Shared\GreatCircle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

/**
 * Polls the hazard feed for the last 30 days and upserts alerts by (source, external_id).
 * A new or changed alert near a watched destination raises HazardAlertChanged.
 */
final readonly class HazardPoller
{
    public const int LOOKBACK_DAYS = 30;

    /** Ongoing alerts the feed has not reported for this long are closed (ends_at = last seen). */
    private const int CLOSE_UNSEEN_AFTER_HOURS = 48;

    public function __construct(
        private HazardProvider $provider,
        private CatalogueReader $catalogue,
        private WatchedDestinations $watched,
    ) {}

    /** @return array{stored: int, changed: int, failed: bool} */
    public function poll(): array
    {
        $destinations = $this->catalogue->allDestinations();
        $now = CarbonImmutable::now()->utc();

        try {
            $events = $this->provider->events($now->subDays(self::LOOKBACK_DAYS), $now, self::boxes($destinations));
        } catch (ConditionsUnavailable $exception) {
            ConditionSync::recordFailure(ConditionSync::HAZARDS, $exception->getMessage());
            Log::warning('Hazard poll failed; serving stored alerts as stale.', ['error' => $exception->getMessage()]);

            return ['stored' => 0, 'changed' => 0, 'failed' => true];
        }

        $changed = [];
        foreach ($events as $event) {
            $alert = $this->upsert($event, $now);
            if ($alert !== null) {
                $changed[] = $alert;
            }
        }

        HazardAlert::query()
            ->whereNull('ends_at')
            ->where('fetched_at', '<', $now->subHours(self::CLOSE_UNSEEN_AFTER_HOURS))
            ->get()
            ->each(fn (HazardAlert $alert) => $alert->forceFill(['ends_at' => $alert->fetched_at])->save());

        ConditionSync::recordSuccess(ConditionSync::HAZARDS);
        $this->announce($changed, $destinations);

        return ['stored' => count($events), 'changed' => count($changed), 'failed' => false];
    }

    /**
     * One box per region around its destinations, padded by the largest alert radius, so an
     * alert just outside the coast still counts.
     *
     * @param  list<DestinationData>  $destinations
     * @return list<BoundingBox>
     */
    public static function boxes(array $destinations): array
    {
        $boxes = [];
        foreach ($destinations as $destination) {
            $box = BoundingBox::around($destination->latitude, $destination->longitude, HazardAlert::MAX_RADIUS_KM);
            $boxes[$destination->regionCode] = isset($boxes[$destination->regionCode]) ? $boxes[$destination->regionCode]->union($box) : $box;
        }

        return array_values($boxes);
    }

    /** Stores the event; returns the alert when it is new or its level, place or dates changed. */
    private function upsert(HazardEvent $event, CarbonImmutable $now): ?HazardAlert
    {
        // The model is fully guarded, so no firstOrNew(): attributes are set explicitly below.
        $alert = HazardAlert::query()->where('source', $event->source)->where('external_id', $event->externalId)->first() ?? new HazardAlert;

        $isNew = ! $alert->exists;
        $changed = $isNew
            || $alert->level !== $event->level
            || ! self::sameMoment($alert->ends_at, $event->endsAt)
            || ! self::sameMoment($alert->starts_at, $event->startsAt)
            || abs(($alert->latitude ?? 0.0) - $event->latitude) > 0.01
            || abs(($alert->longitude ?? 0.0) - $event->longitude) > 0.01;

        $alert->forceFill([
            'source' => $event->source,
            'external_id' => $event->externalId,
            'type' => $event->type,
            'level' => $event->level,
            'title' => $event->title,
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'affected_radius_km' => min($event->affectedRadiusKm, HazardAlert::MAX_RADIUS_KM),
            'starts_at' => $event->startsAt,
            'ends_at' => $event->endsAt,
            'url' => $event->url,
            'fetched_at' => $now,
        ])->save();

        return $changed ? $alert : null;
    }

    /**
     * @param  list<HazardAlert>  $alerts
     * @param  list<DestinationData>  $destinations
     */
    private function announce(array $alerts, array $destinations): void
    {
        if ($alerts === []) {
            return;
        }

        $watched = array_flip($this->watched->upcoming());
        $alertIds = [];
        $destinationIds = [];

        foreach ($alerts as $alert) {
            foreach ($destinations as $destination) {
                if (! isset($watched[$destination->id]) || $alert->latitude === null || $alert->longitude === null) {
                    continue;
                }

                $km = GreatCircle::distanceKm($destination->latitude, $destination->longitude, $alert->latitude, $alert->longitude);
                if ($km <= $alert->affected_radius_km) {
                    $alertIds[$alert->id] = true;
                    $destinationIds[$destination->id] = true;
                }
            }
        }

        if ($alertIds !== []) {
            HazardAlertChanged::dispatch(array_keys($alertIds), array_keys($destinationIds));
        }
    }

    private static function sameMoment(?CarbonImmutable $a, ?CarbonImmutable $b): bool
    {
        return $a === null || $b === null ? $a === $b : $a->getTimestamp() === $b->getTimestamp();
    }
}
