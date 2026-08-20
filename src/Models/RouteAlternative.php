<?php

namespace App\Models;

/**
 * Class RouteAlternative
 * 
 * Model representasi rute lengkap (tipe rute, geometri koordinat, metrik jarak & waktu, profil elevasi, langkah belokan, serta estimasi bahan bakar).
 */
class RouteAlternative
{
    public const TYPE_FASTEST = 'FastestRoute';
    public const TYPE_FUEL_EFFICIENT = 'FuelEfficientRoute';
    public const TYPE_ALLEY_ALTERNATIVE = 'AlleyAlternativeRoute';

    private string $id;
    private string $type;
    private string $title;
    private string $description;
    private float $distanceMeters;
    private float $durationSeconds;
    private array $coordinates; // Array of Coordinates
    private ElevationProfile $elevationProfile;
    private array $steps; // Array of RouteStep
    private ?FuelCalculationResult $fuelCalculation;
    private ?TollCalculationResult $tollCalculation;
    private float $alleyPercentage;
    private string $color;
    private array $trafficInfo;
    private ?RouteWeatherInfo $weatherInfo;

    /**
     * Konstruktor RouteAlternative.
     *
     * @param string $id Identifikator unik rute
     * @param string $type Jenis rute (FastestRoute, FuelEfficientRoute, AlleyAlternativeRoute)
     * @param string $title Judul ramah pengguna
     * @param string $description Deskripsi keunggulan rute
     * @param float $distanceMeters Total jarak dalam meter
     * @param float $durationSeconds Estimasi durasi dalam detik
     * @param array $coordinates Titik-titik lintasan (Coordinates[])
     * @param ElevationProfile $elevationProfile Profil elevasi
     * @param array $steps Langkah-langkah belokan (RouteStep[])
     * @param FuelCalculationResult|null $fuelCalculation Estimasi bahan bakar
     * @param float $alleyPercentage Persentase jalan tikus/gang pada rute (0 - 100%)
     * @param string $color Kode warna hex untuk rendering polyline Leaflet
     * @param array $trafficInfo Rincian informasi analisis kemacetan lalu lintas
     * @param TollCalculationResult|null $tollCalculation Rincian deteksi dan tarif jalan tol
     * @param RouteWeatherInfo|null $weatherInfo Informasi kondisi cuaca dan alert keselamatan
     */
    public function __construct(
        string $id,
        string $type,
        string $title,
        string $description,
        float $distanceMeters,
        float $durationSeconds,
        array $coordinates,
        ElevationProfile $elevationProfile,
        array $steps = [],
        ?FuelCalculationResult $fuelCalculation = null,
        float $alleyPercentage = 0.0,
        string $color = '#3b82f6',
        array $trafficInfo = [],
        ?TollCalculationResult $tollCalculation = null,
        ?RouteWeatherInfo $weatherInfo = null
    ) {
        $this->id = $id;
        $this->type = $type;
        $this->title = $title;
        $this->description = $description;
        $this->distanceMeters = $distanceMeters;
        $this->durationSeconds = $durationSeconds;
        $this->coordinates = $coordinates;
        $this->elevationProfile = $elevationProfile;
        $this->steps = $steps;
        $this->fuelCalculation = $fuelCalculation;
        $this->alleyPercentage = $alleyPercentage;
        $this->color = $color;
        $this->trafficInfo = $trafficInfo;
        $this->tollCalculation = $tollCalculation;
        $this->weatherInfo = $weatherInfo;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getDistanceMeters(): float
    {
        return $this->distanceMeters;
    }

    public function getDurationSeconds(): float
    {
        return $this->durationSeconds;
    }

    public function getCoordinates(): array
    {
        return $this->coordinates;
    }

    public function getElevationProfile(): ElevationProfile
    {
        return $this->elevationProfile;
    }

    public function getSteps(): array
    {
        return $this->steps;
    }

    public function getFuelCalculation(): ?FuelCalculationResult
    {
        return $this->fuelCalculation;
    }

    public function setFuelCalculation(?FuelCalculationResult $fuelCalculation): void
    {
        $this->fuelCalculation = $fuelCalculation;
    }

    public function getAlleyPercentage(): float
    {
        return $this->alleyPercentage;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function getTrafficInfo(): array
    {
        return $this->trafficInfo;
    }

    public function getTollCalculation(): ?TollCalculationResult
    {
        return $this->tollCalculation;
    }

    public function getWeatherInfo(): ?RouteWeatherInfo
    {
        return $this->weatherInfo;
    }

    public function getTotalTripCostIdr(): float
    {
        $fuelCost = $this->fuelCalculation ? $this->fuelCalculation->getTotalCostRupiah() : 0.0;
        $tollCost = $this->tollCalculation ? $this->tollCalculation->getEstimatedTollCostIdr() : 0.0;
        return $fuelCost + $tollCost;
    }

    /**
     * Mengonversi seluruh data rute ke format array terstruktur.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $coordsArray = array_map(function ($coord) {
            if ($coord instanceof Coordinates) {
                return [$coord->getLatitude(), $coord->getLongitude(), $coord->getElevation()];
            }
            return $coord;
        }, $this->coordinates);

        $stepsArray = array_map(function ($step) {
            if ($step instanceof RouteStep) {
                return $step->toArray();
            }
            return $step;
        }, $this->steps);

        $distanceKm = round($this->distanceMeters / 1000, 2);
        $totalCost = $this->getTotalTripCostIdr();

        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'description' => $this->description,
            'color' => $this->color,
            'distance_meters' => round($this->distanceMeters, 1),
            'distance_km' => $distanceKm,
            'distance_formatted' => \App\Utils\Formatter::formatDistance($this->distanceMeters),
            'duration_seconds' => round($this->durationSeconds, 1),
            'duration_formatted' => \App\Utils\Formatter::formatDuration($this->durationSeconds),
            'alley_percentage' => round($this->alleyPercentage, 1),
            'traffic_info' => $this->trafficInfo,
            'elevation_profile' => $this->elevationProfile->toArray(),
            'fuel_calculation' => $this->fuelCalculation ? $this->fuelCalculation->toArray() : null,
            'toll_calculation' => $this->tollCalculation ? $this->tollCalculation->toArray() : null,
            'weather_info' => $this->weatherInfo ? $this->weatherInfo->toArray() : null,
            'total_trip_cost_idr' => round($totalCost),
            'total_trip_cost_formatted' => 'Rp ' . number_format($totalCost, 0, ',', '.'),
            'steps_count' => count($this->steps),
            'steps' => $stepsArray,
            'coordinates' => $coordsArray
        ];
    }
}
