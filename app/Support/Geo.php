<?php

namespace App\Support;

/**
 * IR-04: distances are computed inside the application with the Haversine
 * formula, so no paid mapping API is required.
 */
class Geo
{
    public const EARTH_RADIUS_KM = 6371.0;

    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::EARTH_RADIUS_KM * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Coordinates of a named Nairobi area from config/turfz.php, or null.
     *
     * @return array{0: float, 1: float}|null
     */
    public static function area(?string $name): ?array
    {
        if (! $name) {
            return null;
        }

        foreach (config('turfz.areas') as $area => $coords) {
            if (strcasecmp($area, trim($name)) === 0) {
                return $coords;
            }
        }

        return null;
    }
}
