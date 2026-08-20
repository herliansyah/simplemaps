<?php

namespace App\Services;

use App\Models\ElevationProfile;
use App\Models\FuelCalculationResult;

/**
 * Class FuelCalculationService
 * 
 * Layanan untuk menghitung estimasi konsumsi dan biaya bahan bakar berdasarkan formula multi-faktor (ADR-0001).
 */
class FuelCalculationService
{
    /**
     * Menghitung konsumsi bahan bakar dan estimasi biaya.
     *
     * @param string $transportMode Moda transportasi ('car', 'motorcycle', 'foot')
     * @param float $distanceKm Jarak tempuh dalam kilometer
     * @param ElevationProfile $elevationProfile Profil ketinggian rute
     * @param float $alleyPercentage Persentase jalan sempit/tikus pada rute (0 - 100)
     * @param float|null $customFuelRate Efisiensi kendaraan (km/L). Jika null, memakai nilai default per moda
     * @param string $fuelType Jenis bahan bakar ('pertalite', 'pertamax', 'solar')
     * @param float|null $fuelPricePerLiter Harga per liter dalam Rupiah
     * @param float $trafficIdlingPenalty Faktor penalti kemacetan/idling (0.0 s.d. 0.50)
     * @param int $stepsCount Jumlah belokan/manuver instruksi sepanjang rute
     * @return FuelCalculationResult
     */
    public function calculate(
        string $transportMode,
        float $distanceKm,
        ElevationProfile $elevationProfile,
        float $alleyPercentage = 0.0,
        ?float $customFuelRate = null,
        string $fuelType = 'pertalite',
        ?float $fuelPricePerLiter = null,
        float $trafficIdlingPenalty = 0.0,
        int $stepsCount = 0
    ): FuelCalculationResult {
        // Untuk pejalan kaki, tidak ada konsumsi bahan bakar
        if ($transportMode === 'foot') {
            return new FuelCalculationResult(
                0.0,
                0.0,
                0.0,
                0.0,
                0.0,
                0.0,
                $fuelType,
                0.0
            );
        }

        // Tentukan Base Fuel Rate default (km/L) jika tidak disediakan
        $baseFuelRate = $customFuelRate;
        if ($baseFuelRate === null || $baseFuelRate <= 0) {
            $baseFuelRate = ($transportMode === 'motorcycle') ? 45.0 : 12.0;
        }

        // Tentukan harga per liter default jika tidak disediakan
        if ($fuelPricePerLiter === null || $fuelPricePerLiter <= 0) {
            $priceMap = [
                'pertalite' => 10000.0,
                'pertamax' => 12950.0,
                'solar' => 6800.0
            ];
            $fuelPricePerLiter = $priceMap[strtolower($fuelType)] ?? 10000.0;
        }

        // 1. Konsumsi dasar murni jarak (Liter)
        $baseConsumptionLiters = $distanceKm / $baseFuelRate;

        // 2. Faktor Pengali Elevasi (Elevation Multiplier):
        // Setiap 100 meter total tanjakan menambah ~4% konsumsi BBM.
        // Keberadaan tanjakan curam (>= 8%) menambah penalti 5% per titik tanjakan curam (maksimal +40% sesuai ADR-0001).
        $ascentMeters = $elevationProfile->getTotalAscent();
        $steepSlopeCount = count($elevationProfile->getSteepSlopes());

        $elevationMultiplier = ($ascentMeters / 100.0) * 0.04 + ($steepSlopeCount * 0.05);
        $elevationMultiplier = min(0.40, max(0.0, $elevationMultiplier)); // Cap maksimal +40% sesuai ADR-0001

        // 3. Faktor Kepadatan Manuver (Maneuver Density Penalty):
        // Rute dengan banyak belokan per km (> 1.5 belokan/km) memicu rem-gas berulang
        $maneuverPenalty = 0.0;
        if ($stepsCount > 0 && $distanceKm > 0) {
            $maneuverDensity = $stepsCount / max(1.0, $distanceKm);
            if ($maneuverDensity > 1.5) {
                $maneuverPenalty = min(0.20, ($maneuverDensity - 1.5) * 0.025);
            }
        }

        // 4. Faktor Penalti Jalan Tikus / Stop-and-Go + Penalti Kemacetan + Manuver:
        $alleyRatio = min(100.0, max(0.0, $alleyPercentage)) / 100.0;
        $alleyFactor = ($transportMode === 'motorcycle') ? 0.10 : 0.20;
        $stopAndGoPenalty = ($alleyRatio * $alleyFactor) + $trafficIdlingPenalty + $maneuverPenalty;

        // 5. Total Konsumsi Liter sesuai Formula ADR-0001:
        // Konsumsi = BaseLiter * (1 + ElevationMultiplier) * (1 + StopAndGoPenalty)
        $totalLiters = $baseConsumptionLiters * (1.0 + $elevationMultiplier) * (1.0 + $stopAndGoPenalty);

        // 6. Total Biaya dalam Rupiah
        $totalCostRupiah = $totalLiters * $fuelPricePerLiter;

        return new FuelCalculationResult(
            $baseConsumptionLiters,
            $elevationMultiplier,
            $stopAndGoPenalty,
            $totalLiters,
            $fuelPricePerLiter,
            $totalCostRupiah,
            $fuelType,
            $baseFuelRate
        );
    }
}
