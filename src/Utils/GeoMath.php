<?php

namespace App\Utils;

use App\Models\Coordinates;

/**
 * Class GeoMath
 * 
 * Utilitas perhitungan matematika geospasial (jarak Haversine, bearing, dan interpolasi titik).
 */
class GeoMath
{
    public const EARTH_RADIUS_METERS = 6371000.0;

    /**
     * Menghitung jarak lingkaran besar (Great-circle distance) antara dua titik koordinat dalam meter menggunakan rumus Haversine.
     *
     * @param Coordinates $from Titik asal
     * @param Coordinates $to Titik tujuan
     * @return float Jarak dalam meter
     */
    public static function haversineDistance(Coordinates $from, Coordinates $to): float
    {
        $lat1 = deg2rad($from->getLatitude());
        $lon1 = deg2rad($from->getLongitude());
        $lat2 = deg2rad($to->getLatitude());
        $lon2 = deg2rad($to->getLongitude());

        $dLat = $lat2 - $lat1;
        $dLon = $lon2 - $lon1;

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos($lat1) * cos($lat2) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_METERS * $c;
    }

    /**
     * Menghitung arah kompas (bearing/azimuth) dari titik asal ke titik tujuan dalam derajat (0 - 360).
     *
     * @param Coordinates $from Titik asal
     * @param Coordinates $to Titik tujuan
     * @return float Arah dalam derajat
     */
    public static function calculateBearing(Coordinates $from, Coordinates $to): float
    {
        $lat1 = deg2rad($from->getLatitude());
        $lat2 = deg2rad($to->getLatitude());
        $dLon = deg2rad($to->getLongitude() - $from->getLongitude());

        $y = sin($dLon) * cos($lat2);
        $x = cos($lat1) * sin($lat2) - sin($lat1) * cos($lat2) * cos($dLon);

        $bearing = rad2deg(atan2($y, $x));
        return fmod(($bearing + 360.0), 360.0);
    }
}
