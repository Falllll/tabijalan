<?php

declare(strict_types=1);

return [
    'and' => 'and',

    'day' => [
        'arrival' => 'Arrive and settle in to :city.',
        'move' => 'Travel from :from to :city.',
        'stay' => 'A full day in :city.',
        'departure' => 'Last morning in :city before the flight home.',
        'single' => 'A day trip to :city.',
        'visit' => 'Visit :places.',
        'free_time' => 'Free time to explore :city at your own pace.',
    ],

    'item' => [
        'flight' => 'Flight :from → :to',
        'transport' => 'Transport :from → :to',
        'hotel' => 'Hotel in :city (:tier, :rooms room(s))',
        'meal' => 'Meals and local transport in :city',
        'attraction' => ':name',
        'free_time' => 'Free time in :city',
    ],

    'reason' => [
        'matches' => 'matches: :tags',
        'season' => 'a good season for these dates',
        'low_cost' => 'lower daily costs',
        'no_alerts' => 'no active alerts',
        'alert_nearby' => ':level :type alert nearby',
    ],

    'level' => [
        'green' => 'green',
        'orange' => 'orange',
        'red' => 'red',
    ],

    'hazard' => [
        'earthquake' => 'earthquake',
        'tropical_cyclone' => 'tropical cyclone',
        'flood' => 'flood',
        'volcano' => 'volcano',
        'drought' => 'drought',
        'wildfire' => 'wildfire',
        'protest' => 'protest',
        'closure' => 'closure',
    ],
];
