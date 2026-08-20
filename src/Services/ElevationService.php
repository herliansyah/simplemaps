<?php

namespace App\Services;

use App\Adapters\Elevation\OpenMeteoElevationAdapter;
use App\Adapters\Elevation\SyntheticElevationAdapter;
use App\Contracts\ElevationProviderInterface;
use App\Models\Coordinates;
use App\Models\ElevationProfile;
use App\Utils\GeoMath;

/**
 * Class ElevationService
 * 
 * Layanan domain untuk menganalisis kontur elevasi, menghitung tanjakan/turunan, mendeteksi lereng curam,
 * serta memperkaya deretan koordinat dengan data elevasi digital.
 */
class ElevationService
{
    public const STEEP_SLOPE_THRESHOLD_PERCENT = 8.0;

    private ElevationProviderInterface $primaryProvider;
    private ElevationProviderInterface $fallbackProvider;

    public function __construct(
        ?ElevationProviderInterface $primaryProvider = null,
        ?ElevationProviderInterface $fallbackProvider = null
    ) {
        $this->primaryProvider = $primaryProvider ?? new OpenMeteoElevationAdapter();
        $this->fallbackProvider = $fallbackProvider ?? new SyntheticElevationAdapter();
    }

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

            // Catat sampel elevasi untuk grafik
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
     * Memperkaya deretan koordinat dengan data elevasi digital nyata dari adapter penyedia elevasi.
     *
     * @param array<Coordinates> $coordinates Titik koordinat
     * @param float $roughness Variasi kontur (0.3 untuk rute landai, 1.0 untuk rute standar)
     * @return array<Coordinates>
     */
    public function enrichCoordinatesWithRealElevation(array $coordinates, float $roughness = 1.0): array
    {
        $count = count($coordinates);
        if ($count === 0) {
            return [];
        }

        // Sampling titik untuk query DEM (maksimal 60 sampel agar responsif)
        $sampleStep = max(1, (int) floor($count / 50));
        $sampleIndices = [];
        $sampledCoordinates = [];

        for ($i = 0; $i < $count; $i += $sampleStep) {
            $sampleIndices[] = $i;
            $sampledCoordinates[] = $coordinates[$i];
        }
        if (end($sampleIndices) !== ($count - 1)) {
            $sampleIndices[] = $count - 1;
            $sampledCoordinates[] = $coordinates[$count - 1];
        }

        // Ambil data elevasi dari provider utama
        $realElevations = $this->primaryProvider->getElevations($sampledCoordinates);

        // Fallback jika provider utama gagal
        if (empty($realElevations) || count($realElevations) !== count($sampledCoordinates)) {
            $realElevations = $this->fallbackProvider->getElevations($sampledCoordinates);
        }

        $result = [];
        $numSamples = count($sampleIndices);

        for ($i = 0; $i < $count; $i++) {
            $coord = $coordinates[$i];

            // Cari segmen interpolasi sampel terdekat
            $samplePos = 0;
            while ($samplePos < $numSamples - 1 && $sampleIndices[$samplePos + 1] <= $i) {
                $samplePos++;
            }

            $idxA = $sampleIndices[$samplePos];
            $idxB = $sampleIndices[min($numSamples - 1, $samplePos + 1)];
            $eleA = (float) ($realElevations[$samplePos] ?? 10.0);
            $eleB = (float) ($realElevations[min($numSamples - 1, $samplePos + 1)] ?? $eleA);

            $ratio = ($idxB > $idxA) ? (($i - $idxA) / ($idxB - $idxA)) : 0.0;
            $interpolatedEle = $eleA + ($eleB - $eleA) * $ratio;

            // Terapkan faktor roughness
            $smoothedEle = $interpolatedEle * $roughness + (1.0 - $roughness) * $eleA;

            $result[] = new Coordinates(
                $coord->getLatitude(),
                $coord->getLongitude(),
                round(max(0.0, $smoothedEle), 1)
            );
        }

        return $result;
    }

    /**
     * Memperkaya deretan koordinat dengan data elevasi sintetis (metode legacy kompatibel).
     *
     * @param array<Coordinates> $coordinates
     * @param float $baseElevation
     * @param float $roughness
     * @return array<Coordinates>
     */
    public function generateSyntheticElevations(array $coordinates, float $baseElevation = 15.0, float $roughness = 1.0): array
    {
        return $this->fallbackProvider->getElevations($coordinates) 
            ? $this->enrichCoordinatesWithRealElevation($coordinates, $roughness)
            : $coordinates;
    }
}
