<?php

namespace Modules\Routes\Services;

class DistanceCalculatorService
{
    private const EARTH_RADIUS_KM = 6371.0;

    /**
     * Calculate the total route distance in kilometers from a list of coordinates.
     *
     * @param  array<int, array{lat: float|int|string, lng: float|int|string}>  $path
     */
    public function calculateFromPath(array $path): float
    {
        $points = array_values($path);
        $count = count($points);

        if ($count < 2) {
            return 0.0;
        }

        $totalDistanceKm = 0.0;

        for ($i = 0; $i < $count - 1; $i++) {
            $totalDistanceKm += $this->haversine(
                (float) $points[$i]['lat'],
                (float) $points[$i]['lng'],
                (float) $points[$i + 1]['lat'],
                (float) $points[$i + 1]['lng'],
            );
        }

        return round($totalDistanceKm, 2);
    }

    /**
     * Calculate the great-circle distance in kilometers between two coordinates.
     */
    public function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($deltaLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_KM * $c;
    }
}
