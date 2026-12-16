<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Providers;

use App\Modules\Conditions\Contracts\AlertLevel;
use App\Modules\Conditions\Contracts\BoundingBox;
use App\Modules\Conditions\Contracts\ConditionsUnavailable;
use App\Modules\Conditions\Contracts\HazardEvent;
use App\Modules\Conditions\Contracts\HazardProvider;
use App\Shared\JsonFields;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * GDACS event list (GeoJSON FeatureCollection). Facts from the live API, not the docs:
 *  - alertlevel must list all three levels, the default hides green;
 *  - results come 100 per page, newest first; `pagenumber` pages on, and past the last page the
 *    API answers 204 with an empty body;
 *  - geometry.coordinates is [longitude, latitude]; dates are UTC without an offset;
 *  - a busy server sometimes answers 400 "Timeout expired", which the retries cover.
 */
final readonly class GdacsHazardProvider implements HazardProvider
{
    public const string SOURCE = 'gdacs';

    private const int PAGE_SIZE = 100;

    /** About 13 pages cover 30 days (mostly wildfires); stop well before anything runaway. */
    private const int MAX_PAGES = 30;

    /** @var array<string, string> GDACS event type => our type */
    private const array TYPES = [
        'EQ' => 'earthquake',
        'TC' => 'tropical_cyclone',
        'FL' => 'flood',
        'VO' => 'volcano',
        'DR' => 'drought',
        'WF' => 'wildfire',
    ];

    /** @var array<string, int> our type => affected radius, km (approximate; see DECISIONS.md) */
    private const array RADIUS_KM = [
        'earthquake' => 150,
        'tropical_cyclone' => 300,
        'flood' => 100,
        'volcano' => 50,
        'drought' => 300,
        'wildfire' => 50,
    ];

    /** An earthquake is a point in time; treat it as relevant for this long (aftershocks, damage). */
    private const int EARTHQUAKE_ACTIVE_HOURS = 72;

    public function __construct(
        private string $baseUrl,
        private string $userAgent,
        /** Optional CA bundle path (HTTP_CA_BUNDLE); null = PHP's default trust store. */
        private ?string $caBundle = null,
    ) {}

    public function events(CarbonImmutable $from, CarbonImmutable $to, array $boxes): array
    {
        $events = [];

        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $features = $this->page($from, $to, $page);

            foreach ($features as $feature) {
                $event = self::event($feature);
                if ($event !== null && self::inAnyBox($event, $boxes)) {
                    $events[$event->externalId] = $event;
                }
            }

            if (count($features) < self::PAGE_SIZE) {
                break;
            }
        }

        return array_values($events);
    }

    /** @return list<mixed> */
    private function page(CarbonImmutable $from, CarbonImmutable $to, int $page): array
    {
        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withUserAgent($this->userAgent)
                ->when($this->caBundle !== null, fn ($request) => $request->withOptions(['verify' => $this->caBundle]))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->retry([500, 2000])
                ->get('events/geteventlist/SEARCH', [
                    'eventlist' => implode(';', array_keys(self::TYPES)),
                    'fromdate' => $from->utc()->toDateString(),
                    'todate' => $to->utc()->toDateString(),
                    'alertlevel' => 'green;orange;red',
                    'pagenumber' => $page,
                ]);
        } catch (ConnectionException|RequestException $exception) {
            throw new ConditionsUnavailable('GDACS did not answer: '.$exception->getMessage(), previous: $exception);
        }

        if ($response->status() === 204 || trim($response->body()) === '') {
            return [];
        }

        $features = JsonFields::get($response->json(), 'features');
        if (! is_array($features) || ! array_is_list($features)) {
            throw new ConditionsUnavailable('GDACS answered without a features list.');
        }

        return $features;
    }

    private static function event(mixed $feature): ?HazardEvent
    {
        $type = self::TYPES[JsonFields::string($feature, 'properties.eventtype') ?? ''] ?? null;
        $eventId = JsonFields::int($feature, 'properties.eventid');
        $level = AlertLevel::tryFrom(strtolower(JsonFields::string($feature, 'properties.alertlevel') ?? ''));
        $longitude = JsonFields::float($feature, 'geometry.coordinates.0');
        $latitude = JsonFields::float($feature, 'geometry.coordinates.1');
        $from = self::date(JsonFields::string($feature, 'properties.fromdate'));

        if ($type === null || $eventId === null || $level === null || $latitude === null || $longitude === null || $from === null) {
            return null;
        }

        $to = self::date(JsonFields::string($feature, 'properties.todate'));
        $current = JsonFields::string($feature, 'properties.iscurrent') === 'true';

        $endsAt = match (true) {
            $type === 'earthquake' => $from->addHours(self::EARTHQUAKE_ACTIVE_HOURS),
            $current => null,
            default => $to,
        };

        $title = JsonFields::string($feature, 'properties.name')
            ?? JsonFields::string($feature, 'properties.description')
            ?? ucfirst(str_replace('_', ' ', $type));

        return new HazardEvent(
            source: self::SOURCE,
            externalId: JsonFields::string($feature, 'properties.eventtype').'-'.$eventId,
            type: $type,
            level: $level,
            title: mb_substr($title, 0, 255),
            latitude: $latitude,
            longitude: $longitude,
            affectedRadiusKm: self::RADIUS_KM[$type],
            startsAt: $from,
            endsAt: $endsAt,
            url: JsonFields::string($feature, 'properties.url.report'),
        );
    }

    private static function date(?string $value): ?CarbonImmutable
    {
        if ($value === null) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d\TH:i:s', substr($value, 0, 19), 'UTC');

        return $date === null ? null : $date;
    }

    /** @param  list<BoundingBox>  $boxes */
    private static function inAnyBox(HazardEvent $event, array $boxes): bool
    {
        foreach ($boxes as $box) {
            if ($box->contains($event->latitude, $event->longitude)) {
                return true;
            }
        }

        return false;
    }
}
