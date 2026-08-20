<?php

namespace Tests\Unit;

use App\Models\ElevationProfile;
use App\Services\FuelCalculationService;

/**
 * Class FuelCalculationServiceTest
 * 
 * Pengujian unit untuk formula estimasi konsumsi BBM multi-faktor (ADR-0001).
 */
class FuelCalculationServiceTest
{
    public function testCarFuelCalculationAccuracy(): void
    {
        $service = new FuelCalculationService();

        // Profil rute datar: 24 km, tanpa tanjakan, 0% alley, fuel rate 12 km/L
        $flatProfile = new ElevationProfile(0.0, 0.0, 10.0, 10.0, 0.0, []);
        $result = $service->calculate('car', 24.0, $flatProfile, 0.0, 12.0, 'pertalite', 10000.0);

        assert(abs($result->getBaseConsumptionLiters() - 2.0) < 0.001, "Konsumsi dasar harus 2.0 Liter");
        assert(abs($result->getTotalConsumptionLiters() - 2.0) < 0.001, "Total konsumsi rute datar harus 2.0 Liter");
        assert($result->getTotalCostRupiah() === 20000.0, "Total biaya harus Rp 20.000");
    }

    public function testElevationAndAlleyPenalties(): void
    {
        $service = new FuelCalculationService();

        // Profil berbukit: 100m ascent + 1 steep slope
        $hillyProfile = new ElevationProfile(100.0, 50.0, 120.0, 20.0, 9.5, [1]);
        $result = $service->calculate('car', 24.0, $hillyProfile, 50.0, 12.0, 'pertamax', 12950.0);

        assert($result->getElevationMultiplier() > 0.0, "Pengali elevasi harus bertambah");
        assert($result->getStopAndGoPenalty() > 0.0, "Penalti stop and go alley harus bertambah");
        assert($result->getTotalConsumptionLiters() > $result->getBaseConsumptionLiters(), "Total bensin harus lebih besar dari konsumsi dasar");
    }

    public function testFootModeHasZeroFuelAndCost(): void
    {
        $service = new FuelCalculationService();
        $profile = new ElevationProfile(50.0, 50.0);
        $result = $service->calculate('foot', 5.0, $profile);

        assert($result->getTotalConsumptionLiters() === 0.0, "Pejalan kaki harus 0 Liter");
        assert($result->getTotalCostRupiah() === 0.0, "Pejalan kaki harus Rp 0");
    }
}
