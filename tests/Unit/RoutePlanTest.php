<?php

namespace Tests\Unit;

use App\Models\Coordinates;
use App\Models\ElevationProfile;
use App\Models\FuelCalculationResult;
use App\Models\RouteAlternative;
use App\Models\RoutePlan;

class RoutePlanTest
{
    public function testRoutePlanComparisonAndRecommendation(): void
    {
        $dummyCoords = [new Coordinates(-6.175, 106.827), new Coordinates(-6.200, 106.810)];
        $dummyElevation = new ElevationProfile(5.0, 5.0, 20.0, 10.0, 3.0, [], []);

        // Rute Tercepat: durasi 1200s, biaya BBM Rp 15.000 (1.5 Liter)
        $fuelFastest = new FuelCalculationResult(1.5, 0.0, 0.0, 1.5, 10000.0, 15000.0);
        $fastestRoute = new RouteAlternative(
            'route_fastest_1',
            RouteAlternative::TYPE_FASTEST,
            'Rute Tercepat',
            'Deskripsi',
            15000.0,
            1200.0,
            $dummyCoords,
            $dummyElevation,
            [],
            $fuelFastest
        );

        // Rute Terhemat: durasi 1500s (+5 menit), biaya BBM Rp 10.000 (1.0 Liter) -> Hemat Rp 5.000
        $fuelEco = new FuelCalculationResult(1.0, 0.0, 0.0, 1.0, 10000.0, 10000.0);
        $ecoRoute = new RouteAlternative(
            'route_eco_1',
            RouteAlternative::TYPE_FUEL_EFFICIENT,
            'Rute Terhemat',
            'Deskripsi',
            14000.0,
            1500.0,
            $dummyCoords,
            $dummyElevation,
            [],
            $fuelEco
        );

        $plan = new RoutePlan([$fastestRoute, $ecoRoute], null, 'car');

        assert(count($plan->getRoutes()) === 2, "Jumlah rute harus 2");
        assert($plan->getComparison() !== null, "Comparison tidak boleh null");

        $comparison = $plan->getComparison();
        assert(abs($comparison->getFuelSavingsLiters() - 0.5) < 0.001, "Penghematan liter harus 0.5");
        assert(abs($comparison->getFuelSavingsIdr() - 5000.0) < 0.001, "Penghematan rupiah harus 5000");
        assert(abs($comparison->getExtraTimeMinutes() - 5.0) < 0.001, "Ekstra waktu harus 5 menit");
        assert($comparison->getRecommendedRouteId() === 'route_eco_1', "Rute rekomendasi harus eco");

        $arrayData = $plan->toArray();
        assert($arrayData['routes_count'] === 2, "routes_count harus 2");
        assert($arrayData['comparison']['fuel_savings_formatted'] === 'Rp 5.000', "Format rupiah harus Rp 5.000");
    }
}
