<?php

namespace App\Support;

final class MapConfig
{
    /**
     * Settings handed to the Leaflet scripts through a data-* attribute.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function forClient(array $overrides = []): array
    {
        return array_merge([
            'lat' => (float) config('nagar.map.default_lat'),
            'lng' => (float) config('nagar.map.default_lng'),
            'zoom' => (int) config('nagar.map.default_zoom'),
            'tileUrl' => (string) config('nagar.map.tile_url'),
            'attribution' => (string) config('nagar.map.tile_attribution'),
        ], $overrides);
    }
}
