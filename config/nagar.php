<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Duplicate detection (Pothole complaints)
    |--------------------------------------------------------------------------
    | hamming_threshold: the largest number of different bits (out of 64 for the
    |   "difference" hash) at which two photos are treated as the same pothole.
    | radius_meters: only open complaints this close to the new one are compared.
    | algorithm: difference | perceptual | average | block
    */
    'duplicate' => [
        'hamming_threshold' => (int) env('NAGAR_DUPLICATE_THRESHOLD', 10),
        'radius_meters' => (int) env('NAGAR_DUPLICATE_RADIUS', 50),
        'algorithm' => env('NAGAR_HASH_ALGORITHM', 'difference'),
        'max_candidates' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Photo uploads
    |--------------------------------------------------------------------------
    */
    'uploads' => [
        'max_kb' => (int) env('NAGAR_UPLOAD_MAX_KB', 10240),
        'display_max_size' => 1600,
        'display_quality' => 80,
        'temp_ttl_minutes' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Map (Leaflet + OpenStreetMap)
    |--------------------------------------------------------------------------
    */
    'map' => [
        'default_lat' => (float) env('NAGAR_MAP_LAT', 26.6440),
        'default_lng' => (float) env('NAGAR_MAP_LNG', 87.9930),
        'default_zoom' => (int) env('NAGAR_MAP_ZOOM', 14),
        'tile_url' => env('NAGAR_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'tile_attribution' => env(
            'NAGAR_TILE_ATTRIBUTION',
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Service area (bounding box of the municipality)
    |--------------------------------------------------------------------------
    | Complaints outside this box are rejected.
    */
    'service_area' => [
        'enabled' => (bool) env('NAGAR_SERVICE_AREA_ENABLED', true),
        'min_lat' => (float) env('NAGAR_SERVICE_MIN_LAT', 26.55),
        'max_lat' => (float) env('NAGAR_SERVICE_MAX_LAT', 26.75),
        'min_lng' => (float) env('NAGAR_SERVICE_MIN_LNG', 87.90),
        'max_lng' => (float) env('NAGAR_SERVICE_MAX_LNG', 88.10),
    ],

    'municipality' => env('NAGAR_MUNICIPALITY_NAME', 'Birtamod Municipality'),

    'wards' => (int) env('NAGAR_WARD_COUNT', 10),

];
