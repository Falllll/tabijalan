<?php

declare(strict_types=1);

namespace App\Modules\Planning\Itinerary;

use App\Modules\Agencies\Enums\Locale;
use Illuminate\Contracts\Translation\Translator;
use LogicException;

/**
 * Text from the templates in lang/{en,id}/itinerary.php.
 */
final readonly class TemplateItineraryWriter implements ItineraryWriter
{
    public function __construct(private Translator $translator) {}

    public function daySummary(DayContext $day, Locale $locale): string
    {
        $sentences = [$this->text('day.'.$day->kind, [
            'city' => $day->cityName,
            'from' => $day->previousCityName ?? '',
        ], $locale)];

        if ($day->attractionNames !== []) {
            $sentences[] = $this->text('day.visit', ['places' => $this->list($day->attractionNames, $locale)], $locale);
        }

        if ($day->hasFreeTime) {
            $sentences[] = $this->text('day.free_time', ['city' => $day->cityName], $locale);
        }

        return implode(' ', $sentences);
    }

    public function itemTitle(string $kind, array $parameters, Locale $locale): string
    {
        return $this->text('item.'.$kind, $parameters, $locale);
    }

    public function cityReasons(array $matchedInterests, bool $inSeason, bool $lowCost, Locale $locale, bool $hazardsAssessed = false, ?array $alert = null): array
    {
        $reasons = [];

        if ($matchedInterests !== []) {
            $reasons[] = $this->text('reason.matches', ['tags' => implode(', ', $matchedInterests)], $locale);
        }

        if ($inSeason) {
            $reasons[] = $this->text('reason.season', [], $locale);
        }

        if ($lowCost) {
            $reasons[] = $this->text('reason.low_cost', [], $locale);
        }

        if ($alert !== null) {
            $reasons[] = $this->text('reason.alert_nearby', [
                'level' => $this->text('level.'.$alert['level'], [], $locale),
                'type' => $this->optionalText('hazard.'.$alert['type'], $locale) ?? str_replace('_', ' ', $alert['type']),
            ], $locale);
        } elseif ($hazardsAssessed) {
            $reasons[] = $this->text('reason.no_alerts', [], $locale);
        }

        return $reasons;
    }

    /** @param  list<string>  $items */
    private function list(array $items, Locale $locale): string
    {
        if (count($items) === 1) {
            return $items[0];
        }

        $last = array_pop($items);

        return implode(', ', $items).' '.$this->text('and', [], $locale).' '.$last;
    }

    private function optionalText(string $key, Locale $locale): ?string
    {
        $line = $this->translator->get('itinerary.'.$key, [], $locale->value);

        return is_string($line) && $line !== 'itinerary.'.$key ? $line : null;
    }

    /** @param  array<string, string|int>  $replace */
    private function text(string $key, array $replace, Locale $locale): string
    {
        $line = $this->translator->get('itinerary.'.$key, $replace, $locale->value);

        if (! is_string($line) || $line === 'itinerary.'.$key) {
            throw new LogicException("Missing itinerary template \"{$key}\" for locale {$locale->value}.");
        }

        return $line;
    }
}
