<?php

namespace App\Models;

/**
 * Class TollCalculationResult
 *
 * Value Object yang merepresentasikan hasil deteksi segmen jalan tol dan estimasi tarif tol.
 */
class TollCalculationResult
{
    private bool $hasToll;
    private float $tollDistanceKm;
    private float $estimatedTollCostIdr;
    /** @var array<string> */
    private array $tollSegments;

    /**
     * @param bool $hasToll
     * @param float $tollDistanceKm
     * @param float $estimatedTollCostIdr
     * @param array<string> $tollSegments
     */
    public function __construct(
        bool $hasToll = false,
        float $tollDistanceKm = 0.0,
        float $estimatedTollCostIdr = 0.0,
        array $tollSegments = []
    ) {
        $this->hasToll = $hasToll;
        $this->tollDistanceKm = $tollDistanceKm;
        $this->estimatedTollCostIdr = $estimatedTollCostIdr;
        $this->tollSegments = $tollSegments;
    }

    public function hasTollRoad(): bool
    {
        return $this->hasToll;
    }

    public function getTollDistanceKm(): float
    {
        return $this->tollDistanceKm;
    }

    public function getEstimatedTollCostIdr(): float
    {
        return $this->estimatedTollCostIdr;
    }

    /**
     * @return array<string>
     */
    public function getTollSegments(): array
    {
        return $this->tollSegments;
    }

    public function toArray(): array
    {
        return [
            'has_toll' => $this->hasToll,
            'toll_distance_km' => round($this->tollDistanceKm, 2),
            'estimated_toll_cost_idr' => round($this->estimatedTollCostIdr),
            'toll_cost_formatted' => 'Rp ' . number_format($this->estimatedTollCostIdr, 0, ',', '.'),
            'toll_segments' => $this->tollSegments
        ];
    }
}
