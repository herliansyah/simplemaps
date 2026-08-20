<?php

namespace App\Models;

/**
 * Class RouteComparison
 *
 * Value Object yang merepresentasikan ringkasan komparasi metrik efisiensi bahan bakar dan waktu antar rute.
 */
class RouteComparison
{
    private string $recommendedRouteId;
    private float $fuelSavingsLiters;
    private float $fuelSavingsIdr;
    private float $extraTimeMinutes;

    public function __construct(
        string $recommendedRouteId,
        float $fuelSavingsLiters,
        float $fuelSavingsIdr,
        float $extraTimeMinutes
    ) {
        $this->recommendedRouteId = $recommendedRouteId;
        $this->fuelSavingsLiters = $fuelSavingsLiters;
        $this->fuelSavingsIdr = $fuelSavingsIdr;
        $this->extraTimeMinutes = $extraTimeMinutes;
    }

    public function getRecommendedRouteId(): string
    {
        return $this->recommendedRouteId;
    }

    public function getFuelSavingsLiters(): float
    {
        return $this->fuelSavingsLiters;
    }

    public function getFuelSavingsIdr(): float
    {
        return $this->fuelSavingsIdr;
    }

    public function getExtraTimeMinutes(): float
    {
        return $this->extraTimeMinutes;
    }

    public function toArray(): array
    {
        return [
            'recommended_route_id' => $this->recommendedRouteId,
            'fuel_savings_liters' => round($this->fuelSavingsLiters, 3),
            'fuel_savings_idr' => round(max(0, $this->fuelSavingsIdr)),
            'fuel_savings_formatted' => 'Rp ' . number_format(max(0, $this->fuelSavingsIdr), 0, ',', '.'),
            'extra_time_minutes' => round(max(0, $this->extraTimeMinutes), 1)
        ];
    }
}
