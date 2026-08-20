<?php

namespace App\Models;

/**
 * Class ElevationProfile
 * 
 * Model untuk merepresentasikan profil ketinggian geografis sepanjang rute lintasan.
 */
class ElevationProfile
{
    private float $totalAscent;
    private float $totalDescent;
    private float $maxElevation;
    private float $minElevation;
    private float $maxSlopeGradient;
    private array $steepSlopes;
    private array $elevationPoints;

    /**
     * Konstruktor ElevationProfile.
     *
     * @param float $totalAscent Total tanjakan dalam meter (m)
     * @param float $totalDescent Total turunan dalam meter (m)
     * @param float $maxElevation Titik ketinggian tertinggi dalam meter
     * @param float $minElevation Titik ketinggian terendah dalam meter
     * @param float $maxSlopeGradient Kemiringan tercuram dalam persentase (%)
     * @param array $steepSlopes Daftar titik atau segmen dengan kemiringan >= 8%
     * @param array $elevationPoints Deret ketinggian sampel untuk grafik
     */
    public function __construct(
        float $totalAscent = 0.0,
        float $totalDescent = 0.0,
        float $maxElevation = 0.0,
        float $minElevation = 0.0,
        float $maxSlopeGradient = 0.0,
        array $steepSlopes = [],
        array $elevationPoints = []
    ) {
        $this->totalAscent = $totalAscent;
        $this->totalDescent = $totalDescent;
        $this->maxElevation = $maxElevation;
        $this->minElevation = $minElevation;
        $this->maxSlopeGradient = $maxSlopeGradient;
        $this->steepSlopes = $steepSlopes;
        $this->elevationPoints = $elevationPoints;
    }

    public function getTotalAscent(): float
    {
        return $this->totalAscent;
    }

    public function getTotalDescent(): float
    {
        return $this->totalDescent;
    }

    public function getMaxElevation(): float
    {
        return $this->maxElevation;
    }

    public function getMinElevation(): float
    {
        return $this->minElevation;
    }

    public function getMaxSlopeGradient(): float
    {
        return $this->maxSlopeGradient;
    }

    public function getSteepSlopes(): array
    {
        return $this->steepSlopes;
    }

    public function hasSteepSlopes(): bool
    {
        return count($this->steepSlopes) > 0 || $this->maxSlopeGradient >= 8.0;
    }

    public function getElevationPoints(): array
    {
        return $this->elevationPoints;
    }

    /**
     * Mengonversi model ke array terstruktur.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'total_ascent_meters' => round($this->totalAscent, 1),
            'total_descent_meters' => round($this->totalDescent, 1),
            'max_elevation_meters' => round($this->maxElevation, 1),
            'min_elevation_meters' => round($this->minElevation, 1),
            'max_slope_percent' => round($this->maxSlopeGradient, 2),
            'has_steep_slopes' => $this->hasSteepSlopes(),
            'steep_slopes_count' => count($this->steepSlopes),
            'elevation_points' => $this->elevationPoints
        ];
    }
}
