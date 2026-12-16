<?php

declare(strict_types=1);

return [
    // true = use the in-memory fake weather and hazard providers instead of Open-Meteo and GDACS.
    'fake' => (bool) env('CONDITIONS_FAKE', false),

    // A stored forecast older than this is reported with stale: true (the job runs every 3 hours).
    'weather_stale_after_hours' => 7,

    // Hazard alerts are reported with stale: true when the last good GDACS poll is older than this.
    'hazards_stale_after_minutes' => 90,
];
