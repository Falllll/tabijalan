<?php

declare(strict_types=1);

namespace App\Modules\Planning\Itinerary;

final readonly class DayContext
{
    public const string ARRIVAL = 'arrival';

    public const string MOVE = 'move';

    public const string STAY = 'stay';

    public const string DEPARTURE = 'departure';

    public const string SINGLE = 'single';

    /** @param  list<string>  $attractionNames */
    public function __construct(
        /** one of the constants above */
        public string $kind,
        public string $cityName,
        public ?string $previousCityName,
        public array $attractionNames,
        public bool $hasFreeTime,
    ) {}
}
