<?php

declare(strict_types=1);

/*
 * Approximate demo data. IATA codes and airport coordinates (decimal degrees, WGS 84).
 * Arrival airports for every destination, international gateways, plus Indonesian origin airports.
 *
 * - international: has scheduled international passenger flights (approximate; see DECISIONS.md).
 * - zone: ground-connected area (rail/road network). A leg between zones is a domestic flight.
 */
return [
    // Japan
    ['code' => 'HND', 'name' => 'Tokyo Haneda Airport', 'region' => 'JP', 'latitude' => 35.553333, 'longitude' => 139.781111, 'international' => true, 'zone' => 'jp-main'],
    ['code' => 'KIX', 'name' => 'Kansai International Airport', 'region' => 'JP', 'latitude' => 34.434167, 'longitude' => 135.232778, 'international' => true, 'zone' => 'jp-main'],
    ['code' => 'ITM', 'name' => 'Osaka International Airport (Itami)', 'region' => 'JP', 'latitude' => 34.785500, 'longitude' => 135.438000, 'international' => false, 'zone' => 'jp-main'],
    ['code' => 'HIJ', 'name' => 'Hiroshima Airport', 'region' => 'JP', 'latitude' => 34.436111, 'longitude' => 132.919444, 'international' => true, 'zone' => 'jp-main'],
    ['code' => 'CTS', 'name' => 'New Chitose Airport', 'region' => 'JP', 'latitude' => 42.775278, 'longitude' => 141.692222, 'international' => true, 'zone' => 'jp-main'],
    ['code' => 'OKA', 'name' => 'Naha Airport', 'region' => 'JP', 'latitude' => 26.195833, 'longitude' => 127.645833, 'international' => true, 'zone' => 'jp-okinawa'],

    // Indonesia
    ['code' => 'CGK', 'name' => 'Soekarno-Hatta International Airport', 'region' => 'ID', 'latitude' => -6.125556, 'longitude' => 106.655833, 'international' => true, 'zone' => 'id-java'],
    ['code' => 'SUB', 'name' => 'Juanda International Airport', 'region' => 'ID', 'latitude' => -7.379722, 'longitude' => 112.786944, 'international' => true, 'zone' => 'id-java'],
    ['code' => 'KNO', 'name' => 'Kualanamu International Airport', 'region' => 'ID', 'latitude' => -3.642222, 'longitude' => 98.885278, 'international' => true, 'zone' => 'id-sumatra'],
    ['code' => 'UPG', 'name' => 'Sultan Hasanuddin International Airport', 'region' => 'ID', 'latitude' => -5.061667, 'longitude' => 119.553889, 'international' => true, 'zone' => 'id-sulawesi'],
    ['code' => 'DPS', 'name' => 'I Gusti Ngurah Rai International Airport', 'region' => 'ID', 'latitude' => -8.748056, 'longitude' => 115.167222, 'international' => true, 'zone' => 'id-bali'],
    ['code' => 'YIA', 'name' => 'Yogyakarta International Airport', 'region' => 'ID', 'latitude' => -7.907500, 'longitude' => 110.057222, 'international' => true, 'zone' => 'id-java'],
    ['code' => 'LOP', 'name' => 'Lombok International Airport', 'region' => 'ID', 'latitude' => -8.757322, 'longitude' => 116.276675, 'international' => true, 'zone' => 'id-lombok'],
    ['code' => 'LBJ', 'name' => 'Komodo Airport', 'region' => 'ID', 'latitude' => -8.486667, 'longitude' => 119.888889, 'international' => false, 'zone' => 'id-flores'],
];
