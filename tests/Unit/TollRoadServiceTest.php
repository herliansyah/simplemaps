<?php

namespace Tests\Unit;

use App\Models\Coordinates;
use App\Models\Maneuver;
use App\Models\RouteStep;
use App\Models\TollCalculationResult;
use App\Services\TollRoadService;

class TollRoadServiceTest
{
    public function testTollDetectionAndCalculation(): void
    {
        $tollService = new TollRoadService(1100.0); // Rp 1.100 per km tol

        $steps = [
            new RouteStep("Masuk ke Jl. Pemuda", 2000.0, 180.0, "Jl. Pemuda", Maneuver::DEPART),
            new RouteStep("Masuk ke Jalan Tol Dalam Kota", 8000.0, 400.0, "Jalan Tol Dalam Kota", Maneuver::STRAIGHT),
            new RouteStep("Masuk ke Tol Jagorawi", 12000.0, 600.0, "Tol Jagorawi", Maneuver::STRAIGHT),
            new RouteStep("Keluar tol menuju Jl. Pajajaran", 1500.0, 150.0, "Jl. Pajajaran", Maneuver::ARRIVE)
        ];

        $result = $tollService->analyzeTollSegments($steps, 'car');

        assert($result->hasTollRoad() === true, "Rute harus terdeteksi memiliki jalan tol");
        assert(abs($result->getTollDistanceKm() - 20.0) < 0.001, "Panjang tol harus 20 km (8km + 12km)");
        // 20 km * Rp 1.100 = Rp 22.000
        assert(abs($result->getEstimatedTollCostIdr() - 22000.0) < 0.001, "Estimasi tarif tol harus Rp 22.000");
        assert(count($result->getTollSegments()) === 2, "Harus ada 2 segmen jalan tol");
    }

    public function testMotorcycleHasZeroTollRoad(): void
    {
        $tollService = new TollRoadService();
        $steps = [
            new RouteStep("Masuk ke Jalan Tol Dalam Kota", 8000.0, 400.0, "Jalan Tol Dalam Kota", Maneuver::STRAIGHT)
        ];

        // Sepeda motor tidak boleh masuk tol
        $result = $tollService->analyzeTollSegments($steps, 'motorcycle');
        assert($result->hasTollRoad() === false, "Moda motor tidak boleh dihitung tarif tol");
        assert($result->getEstimatedTollCostIdr() === 0.0, "Tarif tol motor harus 0");
    }

    public function testTollPreferenceInRequestDto(): void
    {
        $dtoPrefer = \App\DTO\RouteCalculationRequest::fromArray([
            'origin' => ['lat' => -6.1754, 'lng' => 106.8272],
            'destination' => ['lat' => -6.5950, 'lng' => 106.8167],
            'mode' => 'car',
            'toll_preference' => 'prefer'
        ]);

        assert($dtoPrefer->getTollPreference() === 'prefer', "Preferensi harus prefer");
        assert($dtoPrefer->shouldPreferTollRoads() === true, "shouldPreferTollRoads harus true");
        assert($dtoPrefer->shouldAvoidTollRoads() === false, "shouldAvoidTollRoads harus false");

        $dtoAvoid = \App\DTO\RouteCalculationRequest::fromArray([
            'origin' => ['lat' => -6.1754, 'lng' => 106.8272],
            'destination' => ['lat' => -6.5950, 'lng' => 106.8167],
            'mode' => 'car',
            'toll_preference' => 'avoid'
        ]);

        assert($dtoAvoid->getTollPreference() === 'avoid', "Preferensi harus avoid");
        assert($dtoAvoid->shouldAvoidTollRoads() === true, "shouldAvoidTollRoads harus true");
        assert($dtoAvoid->shouldPreferTollRoads() === false, "shouldPreferTollRoads harus false");
    }
}
