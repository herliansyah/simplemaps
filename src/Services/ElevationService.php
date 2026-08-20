<?php

namespace App\Services;

use App\Models\Coordinates;
use App\Models\ElevationProfile;
use App\Utils\GeoMath;

/**
 * Class ElevationService
 * 
 * Layanan untuk menganalisis kontur elevasi, menghitung tanjakan/turunan, serta mendeteksi lereng curam.
 */
class ElevationService
{
    public const STEEP_SLOPE_THRESHOLD_PERCENT = 8.0;

    /**
     * Menganalisis deretan titik koordinat untuk menghasilkan profil elevasi lengkap.
     *
     * @param array<Coordinates> $coordinates Daftar titik koordinat dengan elevasi
     * @return ElevationProfile
     */
    public function analyze(array $coordinates): ElevationProfile
    {
        if (empty($coordinates)) {
            return new ElevationProfile();
        }

        $totalAscent = 0.0;
        $totalDescent = 0.0;
        $maxElevation = -INF;
        $minElevation = INF;
        $maxSlopeGradient = 0.0;
        $steepSlopes = [];
        $elevationPoints = [];

        $cumulativeDistance = 0.0;
        $previousCoord = null;

        foreach ($coordinates as $index => $coord) {
            $elevation = $coord->getElevation() ?? 10.0; // Default 10 mdpl jika kosong

            if ($elevation > $maxElevation) {
                $maxElevation = $elevation;
            }
            if ($elevation < $minElevation) {
                $minElevation = $elevation;
            }

            if ($previousCoord !== null) {
                $segmentDistance = GeoMath::haversineDistance($previousCoord, $coord);
                $cumulativeDistance += $segmentDistance;

                $prevElevation = $previousCoord->getElevation() ?? 10.0;
                $elevationDiff = $elevation - $prevElevation;

                if ($elevationDiff > 0) {
                    $totalAscent += $elevationDiff;
                } else {
                    $totalDescent += abs($elevationDiff);
                }

                if ($segmentDistance > 5.0) { // Minimal 5 meter untuk menghindari fluktuasi noise
                    $slopePercent = abs($elevationDiff / $segmentDistance) * 100.0;
                    if ($slopePercent > $maxSlopeGradient) {
                        $maxSlopeGradient = $slopePercent;
                    }

                    if ($slopePercent >= self::STEEP_SLOPE_THRESHOLD_PERCENT) {
                        $steepSlopes[] = [
                            'segment_index' => $index,
                            'from_coordinates' => $previousCoord->toArray(),
                            'to_coordinates' => $coord->toArray(),
                            'slope_percent' => round($slopePercent, 2),
                            'elevation_diff_meters' => round($elevationDiff, 2),
                            'distance_meters' => round($segmentDistance, 1)
                        ];
                    }
                }
            }

            // Catat sampel elevasi setiap ~100m atau titik kunci untuk grafik
            $elevationPoints[] = [
                'distance_meters' => round($cumulativeDistance, 1),
                'elevation_meters' => round($elevation, 1)
            ];

            $previousCoord = $coord;
        }

        if ($minElevation === INF) {
            $minElevation = 0.0;
        }
        if ($maxElevation === -INF) {
            $maxElevation = 0.0;
        }

        return new ElevationProfile(
            $totalAscent,
            $totalDescent,
            $maxElevation,
            $minElevation,
            $maxSlopeGradient,
            $steepSlopes,
            $elevationPoints
        );
    }

    /**
     * Memperkaya deretan koordinat dengan data elevasi sintetis berbasis ketinggian geografis model.
     *
     * @param array<Coordinates> $coordinates Titik koordinat tanpa elevasi
     * @param float $baseElevation Ketinggian dasar dalam mdpl
     * @param float $roughness Variasi topografi
     * @return array<Coordinates>
     */
    public function generateSyntheticElevations(array $coordinates, float $baseElevation = 15.0, float $roughness = 1.0): array
    {
        $count = count($coordinates);
        if ($count === 0) {
            return [];
        }

        $result = [];
        foreach ($coordinates as $i => $coord) {
            $ratio = $i / max(1, $count - 1);
            // Menghasilkan kurva bukit sintetis yang halus dan realistis
            $hillFactor = sin($ratio * M_PI * 2) * 18.0 * $roughness + cos($ratio * M_PI * 4) * 6.0 * $roughness;
            $elevation = max(2.0, $baseElevation + $hillFactor);

            $result[] = new Coordinates(
                $coord->getLatitude(),
                $coord->getLongitude(),
                $elevation
            );
        }

        return $result;
    }
}
