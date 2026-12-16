<?php

declare(strict_types=1);

/*
 * APPROXIMATE DEMO DATA, not for real trip decisions.
 *
 * - climate: 12 rows, January first, of [average temperature in °C, rainy days]; rounded long-term normals.
 * - daily_cost_minor: meals + local transport per person per day, in the region currency
 *   (JPY or IDR, both counted in whole units). Rough estimates.
 * - zone: ground-connected area (rail/road network); moving between zones is a domestic flight.
 * - attractions: real places; ticket_minor is an approximate adult entry price in the region
 *   currency (0 if free); duration_minutes includes a typical visit, not travel to it.
 */
return [
    // ------------------------------------------------------------------ Japan
    [
        'slug' => 'tokyo', 'zone' => 'jp-main', 'name' => 'Tokyo', 'region' => 'JP', 'timezone' => 'Asia/Tokyo',
        'latitude' => 35.676200, 'longitude' => 139.650300, 'airport' => 'HND',
        'tags' => ['culture', 'food', 'nightlife', 'shopping', 'history', 'family', 'nature'],
        'best_months' => [3, 4, 5, 10, 11],
        'daily_cost_minor' => ['budget' => 5000, 'mid' => 10000, 'luxury' => 25000],
        'climate' => [[5.4, 5], [6.1, 6], [9.4, 10], [14.3, 10], [18.8, 11], [21.9, 12], [25.7, 11], [26.9, 8], [23.3, 11], [18.0, 10], [12.5, 7], [7.7, 5]],
        'attractions' => [
            ['name' => 'Senso-ji Temple', 'tags' => ['culture', 'history'], 'indoor' => false, 'minutes' => 90, 'ticket' => 0, 'photo' => 'Senso-ji temple Asakusa Tokyo'],
            ['name' => 'Meiji Jingu', 'tags' => ['culture', 'nature'], 'indoor' => false, 'minutes' => 75, 'ticket' => 0, 'photo' => 'Meiji Jingu shrine forest Tokyo'],
            ['name' => 'Tsukiji Outer Market', 'tags' => ['food', 'shopping'], 'indoor' => false, 'minutes' => 120, 'ticket' => 0, 'photo' => 'Tsukiji outer market sushi'],
            ['name' => 'Tokyo National Museum', 'tags' => ['history', 'culture'], 'indoor' => true, 'minutes' => 120, 'ticket' => 1000, 'photo' => 'Tokyo National Museum Ueno'],
            ['name' => 'teamLab Planets', 'tags' => ['family', 'culture'], 'indoor' => true, 'minutes' => 120, 'ticket' => 3800, 'photo' => 'teamLab Planets digital art'],
            ['name' => 'Omoide Yokocho', 'tags' => ['food', 'nightlife'], 'indoor' => false, 'minutes' => 90, 'ticket' => 0, 'photo' => 'Omoide Yokocho Shinjuku night'],
        ],
    ],
    [
        'slug' => 'kyoto', 'zone' => 'jp-main', 'name' => 'Kyoto', 'region' => 'JP', 'timezone' => 'Asia/Tokyo',
        'latitude' => 35.011600, 'longitude' => 135.768100, 'airport' => 'ITM',
        'tags' => ['culture', 'history', 'food', 'nature', 'family'],
        'best_months' => [3, 4, 5, 10, 11],
        'daily_cost_minor' => ['budget' => 4500, 'mid' => 9000, 'luxury' => 22000],
        'climate' => [[4.8, 8], [5.4, 9], [9.0, 11], [14.7, 10], [19.8, 11], [23.5, 13], [27.3, 13], [28.5, 9], [24.4, 11], [18.4, 8], [12.5, 8], [7.0, 8]],
        'attractions' => [
            ['name' => 'Fushimi Inari Taisha', 'tags' => ['culture', 'history', 'nature'], 'indoor' => false, 'minutes' => 120, 'ticket' => 0, 'photo' => 'Fushimi Inari torii gates'],
            ['name' => 'Kiyomizu-dera', 'tags' => ['culture', 'history'], 'indoor' => false, 'minutes' => 90, 'ticket' => 500, 'photo' => 'Kiyomizu-dera temple Kyoto'],
            ['name' => 'Kinkaku-ji', 'tags' => ['culture', 'history'], 'indoor' => false, 'minutes' => 60, 'ticket' => 500, 'photo' => 'Kinkaku-ji golden pavilion'],
            ['name' => 'Arashiyama Bamboo Grove', 'tags' => ['nature'], 'indoor' => false, 'minutes' => 90, 'ticket' => 0, 'photo' => 'Arashiyama bamboo grove'],
            ['name' => 'Nishiki Market', 'tags' => ['food', 'shopping'], 'indoor' => true, 'minutes' => 90, 'ticket' => 0, 'photo' => 'Nishiki market Kyoto food'],
            ['name' => 'Kyoto Railway Museum', 'tags' => ['family', 'history'], 'indoor' => true, 'minutes' => 120, 'ticket' => 1500, 'photo' => 'Kyoto Railway Museum steam locomotive'],
        ],
    ],
    [
        'slug' => 'osaka', 'zone' => 'jp-main', 'name' => 'Osaka', 'region' => 'JP', 'timezone' => 'Asia/Tokyo',
        'latitude' => 34.693700, 'longitude' => 135.502300, 'airport' => 'ITM',
        'tags' => ['food', 'nightlife', 'shopping', 'family', 'culture', 'history', 'adventure'],
        'best_months' => [3, 4, 5, 10, 11],
        'daily_cost_minor' => ['budget' => 4500, 'mid' => 9000, 'luxury' => 22000],
        'climate' => [[6.2, 6], [6.6, 7], [9.9, 10], [15.2, 10], [20.0, 10], [23.6, 12], [27.7, 11], [29.0, 7], [25.2, 11], [19.5, 8], [13.8, 7], [8.7, 6]],
        'attractions' => [
            ['name' => 'Osaka Castle', 'tags' => ['history', 'culture'], 'indoor' => true, 'minutes' => 90, 'ticket' => 600, 'photo' => 'Osaka Castle main tower'],
            ['name' => 'Dotonbori', 'tags' => ['food', 'nightlife'], 'indoor' => false, 'minutes' => 120, 'ticket' => 0, 'photo' => 'Dotonbori canal neon'],
            ['name' => 'Kuromon Ichiba Market', 'tags' => ['food', 'shopping'], 'indoor' => true, 'minutes' => 90, 'ticket' => 0, 'photo' => 'Kuromon market Osaka'],
            ['name' => 'Osaka Aquarium Kaiyukan', 'tags' => ['family', 'nature'], 'indoor' => true, 'minutes' => 150, 'ticket' => 2700, 'photo' => 'Kaiyukan aquarium whale shark'],
            ['name' => 'Universal Studios Japan', 'tags' => ['family', 'adventure'], 'indoor' => false, 'minutes' => 480, 'ticket' => 9000, 'photo' => 'Universal Studios Japan'],
            ['name' => 'Shinsekai', 'tags' => ['food', 'nightlife'], 'indoor' => false, 'minutes' => 90, 'ticket' => 0, 'photo' => 'Shinsekai Tsutenkaku Osaka'],
        ],
    ],
    [
        'slug' => 'hiroshima', 'zone' => 'jp-main', 'name' => 'Hiroshima', 'region' => 'JP', 'timezone' => 'Asia/Tokyo',
        'latitude' => 34.385300, 'longitude' => 132.455300, 'airport' => 'HIJ',
        'tags' => ['history', 'culture', 'food', 'nature', 'adventure'],
        'best_months' => [3, 4, 5, 10, 11],
        'daily_cost_minor' => ['budget' => 4000, 'mid' => 8000, 'luxury' => 18000],
        'climate' => [[5.4, 6], [6.2, 8], [9.5, 10], [14.9, 10], [19.6, 10], [23.2, 12], [27.2, 11], [28.5, 8], [24.7, 10], [18.9, 6], [13.0, 7], [7.7, 7]],
        'attractions' => [
            ['name' => 'Hiroshima Peace Memorial Museum', 'tags' => ['history'], 'indoor' => true, 'minutes' => 120, 'ticket' => 200, 'photo' => 'Hiroshima Peace Memorial Museum'],
            ['name' => 'Atomic Bomb Dome and Peace Memorial Park', 'tags' => ['history', 'culture'], 'indoor' => false, 'minutes' => 60, 'ticket' => 0, 'photo' => 'Atomic Bomb Dome Hiroshima'],
            ['name' => 'Itsukushima Shrine, Miyajima', 'tags' => ['culture', 'history', 'nature'], 'indoor' => false, 'minutes' => 240, 'ticket' => 300, 'photo' => 'Itsukushima floating torii Miyajima'],
            ['name' => 'Mount Misen Ropeway', 'tags' => ['nature', 'adventure'], 'indoor' => false, 'minutes' => 180, 'ticket' => 2000, 'photo' => 'Mount Misen Miyajima view'],
            ['name' => 'Shukkeien Garden', 'tags' => ['nature', 'culture'], 'indoor' => false, 'minutes' => 60, 'ticket' => 260, 'photo' => 'Shukkeien garden Hiroshima'],
            ['name' => 'Okonomimura', 'tags' => ['food'], 'indoor' => true, 'minutes' => 60, 'ticket' => 0, 'photo' => 'Hiroshima okonomiyaki'],
        ],
    ],
    [
        'slug' => 'sapporo', 'zone' => 'jp-main', 'name' => 'Sapporo', 'region' => 'JP', 'timezone' => 'Asia/Tokyo',
        'latitude' => 43.061800, 'longitude' => 141.354500, 'airport' => 'CTS',
        'tags' => ['food', 'nature', 'adventure', 'shopping', 'nightlife', 'family'],
        'best_months' => [2, 6, 7, 8, 9],
        'daily_cost_minor' => ['budget' => 4500, 'mid' => 8500, 'luxury' => 20000],
        'climate' => [[-3.2, 18], [-2.7, 16], [1.1, 14], [7.3, 10], [13.0, 9], [17.0, 8], [21.1, 9], [22.3, 10], [18.6, 11], [12.1, 13], [5.2, 16], [-0.9, 18]],
        'attractions' => [
            ['name' => 'Sapporo Beer Museum', 'tags' => ['food', 'history'], 'indoor' => true, 'minutes' => 60, 'ticket' => 0, 'photo' => 'Sapporo Beer Museum'],
            ['name' => 'Nijo Market', 'tags' => ['food', 'shopping'], 'indoor' => true, 'minutes' => 60, 'ticket' => 0, 'photo' => 'Nijo market seafood Sapporo'],
            ['name' => 'Odori Park', 'tags' => ['nature', 'family'], 'indoor' => false, 'minutes' => 60, 'ticket' => 0, 'photo' => 'Odori Park Sapporo'],
            ['name' => 'Mount Moiwa Ropeway', 'tags' => ['nature', 'adventure'], 'indoor' => false, 'minutes' => 90, 'ticket' => 2100, 'photo' => 'Mount Moiwa night view Sapporo'],
            ['name' => 'Susukino', 'tags' => ['nightlife', 'food'], 'indoor' => false, 'minutes' => 120, 'ticket' => 0, 'photo' => 'Susukino night Sapporo'],
            ['name' => 'Shiroi Koibito Park', 'tags' => ['family', 'food'], 'indoor' => true, 'minutes' => 90, 'ticket' => 800, 'photo' => 'Shiroi Koibito Park'],
        ],
    ],
    [
        'slug' => 'naha', 'zone' => 'jp-okinawa', 'name' => 'Naha', 'region' => 'JP', 'timezone' => 'Asia/Tokyo',
        'latitude' => 26.212400, 'longitude' => 127.680900, 'airport' => 'OKA',
        'tags' => ['beach', 'nature', 'food', 'culture', 'history', 'shopping', 'family'],
        'best_months' => [3, 4, 10, 11, 12],
        'daily_cost_minor' => ['budget' => 4000, 'mid' => 8000, 'luxury' => 18000],
        'climate' => [[17.3, 11], [17.5, 10], [19.1, 11], [21.5, 10], [24.2, 11], [27.2, 12], [29.1, 9], [29.0, 11], [27.9, 11], [25.5, 9], [22.5, 9], [19.0, 10]],
        'attractions' => [
            ['name' => 'Shurijo Castle Park', 'tags' => ['history', 'culture'], 'indoor' => false, 'minutes' => 90, 'ticket' => 400, 'photo' => 'Shurijo Castle Okinawa'],
            ['name' => 'Kokusai Street', 'tags' => ['shopping', 'food'], 'indoor' => false, 'minutes' => 120, 'ticket' => 0, 'photo' => 'Kokusai Street Naha'],
            ['name' => 'Makishi Public Market', 'tags' => ['food'], 'indoor' => true, 'minutes' => 60, 'ticket' => 0, 'photo' => 'Makishi public market Naha'],
            ['name' => 'Naminoue Beach', 'tags' => ['beach'], 'indoor' => false, 'minutes' => 120, 'ticket' => 0, 'photo' => 'Naminoue beach Naha'],
            ['name' => 'Okinawa Prefectural Museum and Art Museum', 'tags' => ['history', 'culture'], 'indoor' => true, 'minutes' => 120, 'ticket' => 530, 'photo' => 'Okinawa Prefectural Museum'],
            ['name' => 'Okinawa Churaumi Aquarium (day trip)', 'tags' => ['family', 'nature'], 'indoor' => true, 'minutes' => 300, 'ticket' => 2180, 'photo' => 'Churaumi aquarium whale shark'],
        ],
    ],

    // -------------------------------------------------------------- Indonesia
    [
        'slug' => 'jakarta', 'zone' => 'id-java', 'name' => 'Jakarta', 'region' => 'ID', 'timezone' => 'Asia/Jakarta',
        'latitude' => -6.208800, 'longitude' => 106.845600, 'airport' => 'CGK',
        'tags' => ['food', 'shopping', 'nightlife', 'history', 'culture', 'family'],
        'best_months' => [6, 7, 8, 9],
        'daily_cost_minor' => ['budget' => 200000, 'mid' => 450000, 'luxury' => 1200000],
        'climate' => [[27.0, 20], [27.0, 18], [27.5, 16], [28.0, 14], [28.3, 12], [28.0, 9], [27.8, 7], [28.0, 5], [28.3, 6], [28.5, 9], [28.2, 13], [27.6, 16]],
        'attractions' => [
            ['name' => 'National Monument (Monas)', 'tags' => ['history'], 'indoor' => false, 'minutes' => 90, 'ticket' => 15000, 'photo' => 'Monas National Monument Jakarta'],
            ['name' => 'Kota Tua', 'tags' => ['history', 'culture'], 'indoor' => false, 'minutes' => 150, 'ticket' => 0, 'photo' => 'Kota Tua Fatahillah square Jakarta'],
            ['name' => 'National Museum of Indonesia', 'tags' => ['history', 'culture'], 'indoor' => true, 'minutes' => 120, 'ticket' => 25000, 'photo' => 'Museum Nasional Indonesia'],
            ['name' => 'Istiqlal Mosque', 'tags' => ['culture', 'history'], 'indoor' => true, 'minutes' => 60, 'ticket' => 0, 'photo' => 'Istiqlal Mosque Jakarta'],
            ['name' => 'Glodok (Petak Sembilan)', 'tags' => ['food', 'culture'], 'indoor' => false, 'minutes' => 120, 'ticket' => 0, 'photo' => 'Glodok Chinatown Jakarta food'],
            ['name' => 'Taman Mini Indonesia Indah', 'tags' => ['family', 'culture'], 'indoor' => false, 'minutes' => 240, 'ticket' => 25000, 'photo' => 'Taman Mini Indonesia Indah'],
        ],
    ],
    [
        'slug' => 'bandung', 'zone' => 'id-java', 'name' => 'Bandung', 'region' => 'ID', 'timezone' => 'Asia/Jakarta',
        'latitude' => -6.917500, 'longitude' => 107.619100, 'airport' => 'CGK',
        'tags' => ['nature', 'food', 'shopping', 'adventure', 'culture', 'history', 'family'],
        'best_months' => [6, 7, 8, 9],
        'daily_cost_minor' => ['budget' => 150000, 'mid' => 350000, 'luxury' => 900000],
        'climate' => [[23.0, 22], [23.0, 21], [23.2, 22], [23.4, 20], [23.4, 14], [23.0, 9], [22.6, 6], [23.0, 5], [23.6, 8], [23.8, 14], [23.4, 20], [23.1, 22]],
        'attractions' => [
            ['name' => 'Kawah Putih', 'tags' => ['nature', 'adventure'], 'indoor' => false, 'minutes' => 180, 'ticket' => 30000, 'photo' => 'Kawah Putih crater lake'],
            ['name' => 'Tangkuban Perahu', 'tags' => ['nature', 'adventure'], 'indoor' => false, 'minutes' => 180, 'ticket' => 30000, 'photo' => 'Tangkuban Perahu volcano crater'],
            ['name' => 'Gedung Sate', 'tags' => ['history', 'culture'], 'indoor' => true, 'minutes' => 60, 'ticket' => 5000, 'photo' => 'Gedung Sate Bandung'],
            ['name' => 'Braga Street', 'tags' => ['food', 'history', 'shopping'], 'indoor' => false, 'minutes' => 120, 'ticket' => 0, 'photo' => 'Jalan Braga Bandung'],
            ['name' => 'Jalan Riau Factory Outlets', 'tags' => ['shopping'], 'indoor' => true, 'minutes' => 120, 'ticket' => 0, 'photo' => 'Bandung factory outlet shopping'],
            ['name' => 'Saung Angklung Udjo', 'tags' => ['culture', 'family'], 'indoor' => true, 'minutes' => 120, 'ticket' => 60000, 'photo' => 'Saung Angklung Udjo performance'],
        ],
    ],
    [
        'slug' => 'yogyakarta', 'zone' => 'id-java', 'name' => 'Yogyakarta', 'region' => 'ID', 'timezone' => 'Asia/Jakarta',
        'latitude' => -7.795600, 'longitude' => 110.369500, 'airport' => 'YIA',
        'tags' => ['culture', 'history', 'food', 'nature', 'shopping', 'adventure'],
        'best_months' => [5, 6, 7, 8, 9],
        'daily_cost_minor' => ['budget' => 120000, 'mid' => 300000, 'luxury' => 800000],
        'climate' => [[26.2, 20], [26.2, 19], [26.4, 18], [26.6, 13], [26.4, 9], [25.8, 6], [25.2, 4], [25.4, 3], [26.0, 4], [26.8, 9], [26.8, 15], [26.4, 19]],
        'attractions' => [
            ['name' => 'Borobudur Temple', 'tags' => ['culture', 'history'], 'indoor' => false, 'minutes' => 180, 'ticket' => 50000, 'photo' => 'Borobudur temple sunrise'],
            ['name' => 'Prambanan Temple', 'tags' => ['culture', 'history'], 'indoor' => false, 'minutes' => 150, 'ticket' => 50000, 'photo' => 'Prambanan temple Yogyakarta'],
            ['name' => 'Kraton Yogyakarta', 'tags' => ['culture', 'history'], 'indoor' => false, 'minutes' => 90, 'ticket' => 15000, 'photo' => 'Kraton Yogyakarta palace'],
            ['name' => 'Taman Sari Water Castle', 'tags' => ['history', 'culture'], 'indoor' => false, 'minutes' => 60, 'ticket' => 15000, 'photo' => 'Taman Sari water castle'],
            ['name' => 'Malioboro Street', 'tags' => ['shopping', 'food'], 'indoor' => false, 'minutes' => 120, 'ticket' => 0, 'photo' => 'Malioboro street Yogyakarta'],
            ['name' => 'Jomblang Cave', 'tags' => ['adventure', 'nature'], 'indoor' => false, 'minutes' => 240, 'ticket' => 500000, 'photo' => 'Jomblang cave light beam'],
        ],
    ],
    [
        'slug' => 'ubud', 'zone' => 'id-bali', 'name' => 'Ubud', 'region' => 'ID', 'timezone' => 'Asia/Makassar',
        'latitude' => -8.506900, 'longitude' => 115.262500, 'airport' => 'DPS',
        'tags' => ['culture', 'nature', 'food', 'adventure', 'shopping', 'history', 'family'],
        'best_months' => [5, 6, 7, 8, 9],
        'daily_cost_minor' => ['budget' => 200000, 'mid' => 450000, 'luxury' => 1300000],
        'climate' => [[25.5, 21], [25.5, 19], [25.4, 18], [25.3, 13], [24.8, 9], [24.0, 8], [23.5, 6], [23.6, 5], [24.2, 6], [25.0, 9], [25.4, 14], [25.5, 19]],
        'attractions' => [
            ['name' => 'Sacred Monkey Forest Sanctuary', 'tags' => ['nature', 'family'], 'indoor' => false, 'minutes' => 90, 'ticket' => 80000, 'photo' => 'Ubud monkey forest'],
            ['name' => 'Tegallalang Rice Terraces', 'tags' => ['nature'], 'indoor' => false, 'minutes' => 120, 'ticket' => 25000, 'photo' => 'Tegallalang rice terraces Bali'],
            ['name' => 'Ubud Palace', 'tags' => ['culture', 'history'], 'indoor' => false, 'minutes' => 45, 'ticket' => 0, 'photo' => 'Ubud Palace Puri Saren'],
            ['name' => 'Ubud Art Market', 'tags' => ['shopping', 'culture'], 'indoor' => false, 'minutes' => 90, 'ticket' => 0, 'photo' => 'Ubud art market'],
            ['name' => 'Tirta Empul Temple', 'tags' => ['culture', 'history'], 'indoor' => false, 'minutes' => 120, 'ticket' => 75000, 'photo' => 'Tirta Empul water temple'],
            ['name' => 'Campuhan Ridge Walk', 'tags' => ['nature', 'adventure'], 'indoor' => false, 'minutes' => 90, 'ticket' => 0, 'photo' => 'Campuhan ridge walk Ubud'],
        ],
    ],
    [
        'slug' => 'lombok', 'zone' => 'id-lombok', 'name' => 'Lombok (Mataram)', 'region' => 'ID', 'timezone' => 'Asia/Makassar',
        'latitude' => -8.583300, 'longitude' => 116.116700, 'airport' => 'LOP',
        'tags' => ['beach', 'nature', 'adventure', 'culture', 'nightlife'],
        'best_months' => [5, 6, 7, 8, 9],
        'daily_cost_minor' => ['budget' => 180000, 'mid' => 400000, 'luxury' => 1100000],
        'climate' => [[27.0, 18], [27.0, 17], [27.0, 16], [27.0, 12], [26.6, 7], [25.9, 5], [25.4, 4], [25.6, 3], [26.2, 4], [27.0, 7], [27.3, 12], [27.2, 17]],
        'attractions' => [
            ['name' => 'Gili Trawangan day trip', 'tags' => ['beach', 'nightlife', 'adventure'], 'indoor' => false, 'minutes' => 480, 'ticket' => 0, 'photo' => 'Gili Trawangan beach'],
            ['name' => 'Senggigi Beach', 'tags' => ['beach'], 'indoor' => false, 'minutes' => 180, 'ticket' => 0, 'photo' => 'Senggigi beach Lombok sunset'],
            ['name' => 'Sendang Gile and Tiu Kelep Waterfalls', 'tags' => ['nature', 'adventure'], 'indoor' => false, 'minutes' => 240, 'ticket' => 20000, 'photo' => 'Tiu Kelep waterfall Lombok'],
            ['name' => 'Sade Sasak Village', 'tags' => ['culture', 'history'], 'indoor' => false, 'minutes' => 90, 'ticket' => 0, 'photo' => 'Sade Sasak village Lombok'],
            ['name' => 'Tanjung Aan Beach', 'tags' => ['beach', 'nature'], 'indoor' => false, 'minutes' => 180, 'ticket' => 0, 'photo' => 'Tanjung Aan beach Lombok'],
        ],
    ],
    [
        'slug' => 'labuan-bajo', 'zone' => 'id-flores', 'name' => 'Labuan Bajo', 'region' => 'ID', 'timezone' => 'Asia/Makassar',
        'latitude' => -8.496400, 'longitude' => 119.887700, 'airport' => 'LBJ',
        'tags' => ['nature', 'beach', 'adventure', 'food'],
        'best_months' => [4, 5, 6, 7, 8, 9],
        'daily_cost_minor' => ['budget' => 220000, 'mid' => 500000, 'luxury' => 1400000],
        'climate' => [[28.0, 17], [28.0, 16], [28.0, 14], [28.2, 8], [27.8, 4], [27.0, 2], [26.5, 1], [26.8, 1], [27.6, 1], [28.4, 3], [28.6, 8], [28.3, 14]],
        'attractions' => [
            ['name' => 'Komodo National Park boat trip', 'tags' => ['nature', 'adventure'], 'indoor' => false, 'minutes' => 600, 'ticket' => 150000, 'photo' => 'Komodo dragon national park'],
            ['name' => 'Padar Island viewpoint', 'tags' => ['nature', 'adventure'], 'indoor' => false, 'minutes' => 240, 'ticket' => 0, 'photo' => 'Padar island viewpoint'],
            ['name' => 'Pink Beach snorkelling', 'tags' => ['beach', 'nature'], 'indoor' => false, 'minutes' => 180, 'ticket' => 0, 'photo' => 'Pink beach Komodo'],
            ['name' => 'Batu Cermin Cave', 'tags' => ['nature', 'adventure'], 'indoor' => true, 'minutes' => 60, 'ticket' => 20000, 'photo' => 'Batu Cermin cave Labuan Bajo'],
            ['name' => 'Kampung Ujung night food market', 'tags' => ['food'], 'indoor' => false, 'minutes' => 90, 'ticket' => 0, 'photo' => 'Labuan Bajo seafood night market'],
        ],
    ],
];
