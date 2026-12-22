<?php
declare(strict_types=1);

namespace App\Services;

final class GeoService
{
    private const EARTH_RADIUS_KM = 6371.0088;

    public function distanceKm(
        float $lat1,
        float $lng1,
        float $lat2,
        float $lng2
    ): float {
        $this->validateCoordinates($lat1, $lng1);
        $this->validateCoordinates($lat2, $lng2);

        $lat1Rad = deg2rad($lat1);
        $lat2Rad = deg2rad($lat2);
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1Rad)
            * cos($lat2Rad)
            * sin($deltaLng / 2) ** 2;

        $a = min(1.0, max(0.0, $a));

        $centralAngle = 2 * atan2(
            sqrt($a),
            sqrt(1 - $a)
        );

        return self::EARTH_RADIUS_KM * $centralAngle;
    }

    public function bearing(
        float $lat1,
        float $lng1,
        float $lat2,
        float $lng2
    ): float {
        $this->validateCoordinates($lat1, $lng1);
        $this->validateCoordinates($lat2, $lng2);

        $lat1Rad = deg2rad($lat1);
        $lat2Rad = deg2rad($lat2);
        $deltaLng = deg2rad($lng2 - $lng1);

        $y = sin($deltaLng) * cos($lat2Rad);

        $x = cos($lat1Rad) * sin($lat2Rad)
            - sin($lat1Rad) * cos($lat2Rad) * cos($deltaLng);

        $degrees = rad2deg(atan2($y, $x));

        return fmod($degrees + 360.0, 360.0);
    }

    private function validateCoordinates(
        float $latitude,
        float $longitude
    ): void {
        if (!is_finite($latitude) || $latitude < -90 || $latitude > 90) {
            throw new \InvalidArgumentException(
                'Latitude must be between -90 and 90.'
            );
        }

        if (!is_finite($longitude) || $longitude < -180 || $longitude > 180) {
            throw new \InvalidArgumentException(
                'Longitude must be between -180 and 180.'
            );
        }
    }
}