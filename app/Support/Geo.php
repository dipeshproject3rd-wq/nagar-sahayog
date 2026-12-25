<?php

namespace App\Support;

final class Geo
{
    private const EARTH_RADIUS_METERS = 6371000.0;

    private const METERS_PER_DEGREE_LATITUDE = 111320.0;

    /** Distance in metres between two points (haversine formula). */
    public static function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_METERS * asin(min(1.0, sqrt($a)));
    }

    /**
     * A square around a point. Used to pre-filter rows in SQL before the exact
     * distance check, so the database can use its latitude/longitude index.
     *
     * @return array{0: float, 1: float, 2: float, 3: float} [minLat, maxLat, minLng, maxLng]
     */
    public static function boundingBox(float $lat, float $lng, float $meters): array
    {
        $dLat = $meters / self::METERS_PER_DEGREE_LATITUDE;
        $dLng = $meters / (self::METERS_PER_DEGREE_LATITUDE * max(cos(deg2rad($lat)), 0.000001));

        return [$lat - $dLat, $lat + $dLat, $lng - $dLng, $lng + $dLng];
    }

    /** Is the point inside the municipality's box? */
    public static function withinServiceArea(float $lat, float $lng): bool
    {
        $area = config('nagar.service_area');

        if (! ($area['enabled'] ?? false)) {
            return true;
        }

        return $lat >= $area['min_lat'] && $lat <= $area['max_lat']
            && $lng >= $area['min_lng'] && $lng <= $area['max_lng'];
    }
}
