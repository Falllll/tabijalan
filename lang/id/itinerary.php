<?php

declare(strict_types=1);

return [
    'and' => 'dan',

    'day' => [
        'arrival' => 'Tiba dan beristirahat di :city.',
        'move' => 'Perjalanan dari :from ke :city.',
        'stay' => 'Seharian penuh di :city.',
        'departure' => 'Pagi terakhir di :city sebelum penerbangan pulang.',
        'single' => 'Perjalanan sehari ke :city.',
        'visit' => 'Kunjungi :places.',
        'free_time' => 'Waktu bebas untuk menjelajahi :city sesuai keinginan.',
    ],

    'item' => [
        'flight' => 'Penerbangan :from → :to',
        'transport' => 'Transportasi :from → :to',
        'hotel' => 'Hotel di :city (:tier, :rooms kamar)',
        'meal' => 'Makan dan transportasi lokal di :city',
        'attraction' => ':name',
        'free_time' => 'Waktu bebas di :city',
    ],

    'reason' => [
        'matches' => 'cocok: :tags',
        'season' => 'musim yang baik untuk tanggal ini',
        'low_cost' => 'biaya harian lebih rendah',
        'no_alerts' => 'tidak ada peringatan aktif',
        'alert_nearby' => 'peringatan :type tingkat :level di dekatnya',
    ],

    'level' => [
        'green' => 'hijau',
        'orange' => 'oranye',
        'red' => 'merah',
    ],

    'hazard' => [
        'earthquake' => 'gempa bumi',
        'tropical_cyclone' => 'siklon tropis',
        'flood' => 'banjir',
        'volcano' => 'gunung api',
        'drought' => 'kekeringan',
        'wildfire' => 'kebakaran hutan',
        'protest' => 'unjuk rasa',
        'closure' => 'penutupan',
    ],
];
