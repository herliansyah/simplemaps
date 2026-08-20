<?php

namespace App\Models;

/**
 * Class FuelCalculationResult
 * 
 * Model untuk merepresentasikan hasil estimasi konsumsi dan biaya bahan bakar.
 */
class FuelCalculationResult
{
    private float $baseConsumptionLiters;
    private float $elevationMultiplier;
    private float $stopAndGoPenalty;
    private float $totalConsumptionLiters;
    private float $fuelPricePerLiter;
    private float $totalCostRupiah;
    private string $fuelType;
    private float $baseFuelRateKmPerLiter;

    /**
     * Konstruktor FuelCalculationResult.
     *
     * @param float $baseConsumptionLiters Konsumsi dasar murni jarak (Liter)
     * @param float $elevationMultiplier Faktor pengali beban tanjakan (misal 0.15 untuk +15%)
     * @param float $stopAndGoPenalty Faktor penalti jalan sempit/stop-and-go (misal 0.10 untuk +10%)
     * @param float $totalConsumptionLiters Total konsumsi bahan bakar dalam Liter
     * @param float $fuelPricePerLiter Harga per liter dalam Rupiah
     * @param float $totalCostRupiah Total biaya dalam Rupiah
     * @param string $fuelType Jenis bahan bakar (pertalite, pertamax, solar)
     * @param float $baseFuelRateKmPerLiter Efisiensi standar kendaraan (km/L)
     */
    public function __construct(
        float $baseConsumptionLiters = 0.0,
        float $elevationMultiplier = 0.0,
        float $stopAndGoPenalty = 0.0,
        float $totalConsumptionLiters = 0.0,
        float $fuelPricePerLiter = 0.0,
        float $totalCostRupiah = 0.0,
        string $fuelType = 'pertalite',
        float $baseFuelRateKmPerLiter = 12.0
    ) {
        $this->baseConsumptionLiters = $baseConsumptionLiters;
        $this->elevationMultiplier = $elevationMultiplier;
        $this->stopAndGoPenalty = $stopAndGoPenalty;
        $this->totalConsumptionLiters = $totalConsumptionLiters;
        $this->fuelPricePerLiter = $fuelPricePerLiter;
        $this->totalCostRupiah = $totalCostRupiah;
        $this->fuelType = $fuelType;
        $this->baseFuelRateKmPerLiter = $baseFuelRateKmPerLiter;
    }

    public function getBaseConsumptionLiters(): float
    {
        return $this->baseConsumptionLiters;
    }

    public function getElevationMultiplier(): float
    {
        return $this->elevationMultiplier;
    }

    public function getStopAndGoPenalty(): float
    {
        return $this->stopAndGoPenalty;
    }

    public function getTotalConsumptionLiters(): float
    {
        return $this->totalConsumptionLiters;
    }

    public function getFuelPricePerLiter(): float
    {
        return $this->fuelPricePerLiter;
    }

    public function getTotalCostRupiah(): float
    {
        return $this->totalCostRupiah;
    }

    public function getFuelType(): string
    {
        return $this->fuelType;
    }

    public function getBaseFuelRateKmPerLiter(): float
    {
        return $this->baseFuelRateKmPerLiter;
    }

    /**
     * Mengonversi hasil perhitungan ke array terstruktur.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'fuel_type' => $this->fuelType,
            'fuel_price_per_liter' => $this->fuelPricePerLiter,
            'base_fuel_rate_kml' => $this->baseFuelRateKmPerLiter,
            'base_liters' => round($this->baseConsumptionLiters, 3),
            'elevation_impact_percent' => round($this->elevationMultiplier * 100, 1),
            'stop_and_go_penalty_percent' => round($this->stopAndGoPenalty * 100, 1),
            'total_liters' => round($this->totalConsumptionLiters, 3),
            'total_cost_idr' => round($this->totalCostRupiah),
            'total_cost_formatted' => 'Rp ' . number_format($this->totalCostRupiah, 0, ',', '.')
        ];
    }
}
