<?php

namespace App\Services;

use App\Models\Coordinates;
use App\Models\ElevationProfile;
use App\Models\Maneuver;
use App\Models\RouteAlternative;
use App\Models\RouteStep;
use App\Models\TollCalculationResult;
use App\Utils\GeoMath;

/**
 * Class RoutingSimulator
 * 
 * Mesin simulator rute mandiri untuk menghasilkan rute alternatif sintetis yang realistis, profil elevasi, analisis kemacetan, serta instruksi belokan tanpa ketergantungan API eksternal.
 */
class RoutingSimulator
{
    private ElevationService $elevationService;
    private FuelCalculationService $fuelCalculationService;
    private TrafficService $trafficService;
    private TollRoadService $tollRoadService;

    public function __construct(
        ElevationService $elevationService,
        FuelCalculationService $fuelCalculationService,
        ?TrafficService $trafficService = null,
        ?TollRoadService $tollRoadService = null
    ) {
        $this->elevationService = $elevationService;
        $this->fuelCalculationService = $fuelCalculationService;
        $this->trafficService = $trafficService ?? new TrafficService();
        $this->tollRoadService = $tollRoadService ?? new TollRoadService();
    }

    /**
     * Menghasilkan daftar 3 alternatif rute (Fastest, FuelEfficient, AlleyAlternative).
     *
     * @param Coordinates $origin Titik keberangkatan
     * @param Coordinates $destination Titik tujuan
     * @param array<Coordinates> $waypoints Titik perantara
     * @param string $mode Moda transportasi ('car', 'motorcycle', 'foot')
     * @param string $alleyPreference Preferensi jalan tikus ('avoid', 'allow', 'prefer')
     * @param bool $avoidSteepSlopes Opsi hindari tanjakan curam
     * @param float|null $fuelRate Efisiensi BBM
     * @param string $fuelType Jenis BBM
     * @param float|null $fuelPrice Harga BBM
     * @param string $departureTime Waktu keberangkatan ('now', 'morning_rush', 'evening_rush', 'off_peak')
     * @return array<RouteAlternative>
     */
    public function generateAlternatives(
        Coordinates $origin,
        Coordinates $destination,
        array $waypoints = [],
        string $mode = 'car',
        string $alleyPreference = 'avoid',
        bool $avoidSteepSlopes = false,
        ?float $fuelRate = null,
        string $fuelType = 'pertalite',
        ?float $fuelPrice = null,
        string $departureTime = 'now',
        string $tollPreference = 'allow'
    ): array {
        // Hitung jarak garis lurus dasar (Direct Distance)
        $directDistance = GeoMath::haversineDistance($origin, $destination);
        if ($directDistance < 100) {
            $directDistance = 500; // Minimal 500m untuk simulasi
        }

        $routes = [];

        // 1. FastestRoute (Rute Tercepat: Jalan Utama)
        $routes[] = $this->buildSingleRoute(
            RouteAlternative::TYPE_FASTEST,
            ($mode === 'foot') ? 'Rute Trotoar / Jalan Utama' : 'Rute Tercepat (Jalan Utama)',
            ($mode === 'foot') ? 'Menyusuri jalan raya dan trotoar utama dengan navigasi mudah.' : 'Memprioritaskan jalan arteri utama untuk meminimalkan waktu tempuh.',
            $origin,
            $destination,
            $waypoints,
            $directDistance * 1.25, // Jalan utama sedikit memutar (+25% dari garis lurus)
            $this->getSpeedForMode($mode, 'main_road'),
            0.08, // 8% alley
            1.2,  // Roughness elevasi standar
            '#2563eb', // Biru
            $mode,
            $fuelRate,
            $fuelType,
            $fuelPrice,
            $departureTime,
            1
        );

        // 2. FuelEfficientRoute (Rute Paling Hemat BBM / Paling Landai bagi Pejalan Kaki)
        $routes[] = $this->buildSingleRoute(
            RouteAlternative::TYPE_FUEL_EFFICIENT,
            ($mode === 'foot') ? 'Rute Paling Landai (Hemat Tenaga)' : 'Rute Paling Hemat BBM',
            ($mode === 'foot') ? 'Mengutamakan kontur jalan yang rata/landai dengan tanjakan minimal.' : 'Mengoptimalkan rute yang landai dengan tanjakan minim dan hambatan rendah.',
            $origin,
            $destination,
            $waypoints,
            $directDistance * 1.20,
            $this->getSpeedForMode($mode, 'eco_road'),
            0.05, // 5% alley
            $avoidSteepSlopes ? 0.3 : 0.6, // Kontur sangat landai
            '#16a34a', // Hijau
            $mode,
            $fuelRate,
            $fuelType,
            $fuelPrice,
            $departureTime,
            2
        );

        // 3. AlleyAlternativeRoute (Rute Jalan Tikus / Gang Pintas)
        $alleyAlleyPercentage = ($mode === 'car') ? 35.0 : 65.0;
        $routes[] = $this->buildSingleRoute(
            RouteAlternative::TYPE_ALLEY_ALTERNATIVE,
            ($mode === 'foot') ? 'Rute Pintasan Gang & Jalur Pejalan Kaki' : 'Rute Alternatif Jalan Tikus',
            ($mode === 'foot') ? 'Memanfaatkan gang kecil dan jalan setapak warga untuk memotong jarak tempuh.' : 'Memanfaatkan jalan lingkungan dan gang alternatif untuk memotong rute.',
            $origin,
            $destination,
            $waypoints,
            $directDistance * 1.08, // Jarak lebih pendek (-10-15% dari jalan utama)
            $this->getSpeedForMode($mode, 'alley_road'),
            $alleyAlleyPercentage / 100.0,
            0.9,
            '#ea580c', // Oranye
            $mode,
            $fuelRate,
            $fuelType,
            $fuelPrice,
            $departureTime,
            3
        );

        // Urutkan rute sesuai preferensi pengguna
        if ($alleyPreference === 'prefer' && ($mode === 'motorcycle' || $mode === 'foot')) {
            usort($routes, function (RouteAlternative $a, RouteAlternative $b) {
                return $a->getType() === RouteAlternative::TYPE_ALLEY_ALTERNATIVE ? -1 : 1;
            });
        } elseif ($tollPreference === 'prefer' && $mode === 'car') {
            usort($routes, function (RouteAlternative $a, RouteAlternative $b) {
                $aHasToll = $a->getTollCalculation() && $a->getTollCalculation()->hasTollRoad();
                $bHasToll = $b->getTollCalculation() && $b->getTollCalculation()->hasTollRoad();
                if ($aHasToll && !$bHasToll) return -1;
                if (!$aHasToll && $bHasToll) return 1;
                return 0;
            });
        } elseif ($tollPreference === 'avoid' && $mode === 'car') {
            usort($routes, function (RouteAlternative $a, RouteAlternative $b) {
                $aHasToll = $a->getTollCalculation() && $a->getTollCalculation()->hasTollRoad();
                $bHasToll = $b->getTollCalculation() && $b->getTollCalculation()->hasTollRoad();
                if (!$aHasToll && $bHasToll) return -1;
                if ($aHasToll && !$bHasToll) return 1;
                return 0;
            });
        }

        return $routes;
    }

    /**
     * Membangun satu rute alternatif secara terperinci.
     */
    private function buildSingleRoute(
        string $type,
        string $title,
        string $description,
        Coordinates $origin,
        Coordinates $destination,
        array $waypoints,
        float $targetDistanceMeters,
        float $averageSpeedKmh,
        float $alleyRatio,
        float $elevationRoughness,
        string $colorHex,
        string $mode,
        ?float $fuelRate,
        string $fuelType,
        ?float $fuelPrice,
        string $departureTime,
        int $curveSeed
    ): RouteAlternative {
        // Hasilkan deretan titik koordinat interpolasi realistis
        $coordinates = $this->interpolateCoordinates($origin, $destination, $waypoints, $curveSeed);

        // Pasang profil ketinggian nyata (Open-Meteo DEM)
        $coordinatesWithElevation = $this->elevationService->enrichCoordinatesWithRealElevation($coordinates, $elevationRoughness);
        $elevationProfile = $this->elevationService->analyze($coordinatesWithElevation);

        // Hitung durasi dasar
        $baseDurationSeconds = ($targetDistanceMeters / 1000.0 / max(5.0, $averageSpeedKmh)) * 3600.0;

        // Analisis kondisi kemacetan lalu lintas berbasis waktu
        $trafficInfo = $this->trafficService->analyzeTraffic(
            $departureTime,
            $mode,
            $type,
            $baseDurationSeconds,
            $alleyRatio * 100.0
        );

        $durationSeconds = $trafficInfo['adjusted_duration_seconds'];

        // Hitung estimasi bahan bakar dengan penalti macet
        $distanceKm = $targetDistanceMeters / 1000.0;
        $fuelCalc = $this->fuelCalculationService->calculate(
            $mode,
            $distanceKm,
            $elevationProfile,
            $alleyRatio * 100.0,
            $fuelRate,
            $fuelType,
            $fuelPrice,
            $trafficInfo['fuel_idling_penalty_ratio'] ?? 0.0
        );

        // Hasilkan langkah navigasi (RouteSteps)
        $steps = $this->generateSyntheticSteps($coordinatesWithElevation, $targetDistanceMeters, $durationSeconds, $type);

        // Jika tipe fastest pada moda mobil dan jarak >= 5km, simulasikan segmen jalan tol
        $tollCalc = null;
        if ($mode === 'car') {
            $tollCalc = $this->tollRoadService->analyzeTollSegments($steps, $mode);
            if ($type === RouteAlternative::TYPE_FASTEST && $targetDistanceMeters >= 5000.0) {
                $tollDistKm = round($distanceKm * 0.6, 1);
                $tollCost = $tollDistKm * 1100.0;
                $tollCalc = new TollCalculationResult(true, $tollDistKm, $tollCost, ['Tol Dalam Kota / Arteri Utama']);
            }
        }

        return new RouteAlternative(
            uniqid('sim_'),
            $type,
            $title,
            $description,
            $targetDistanceMeters,
            $durationSeconds,
            $coordinatesWithElevation,
            $elevationProfile,
            $steps,
            $fuelCalc,
            $alleyRatio * 100.0,
            $colorHex,
            $trafficInfo,
            $tollCalc
        );
    }

    /**
     * Menginterpolasi titik koordinat dengan kelengkungan geografis alami.
     */
    private function interpolateCoordinates(
        Coordinates $origin,
        Coordinates $destination,
        array $waypoints,
        int $seed
    ): array {
        $keyPoints = array_merge([$origin], $waypoints, [$destination]);
        $result = [];

        for ($k = 0; $k < count($keyPoints) - 1; $k++) {
            $p1 = $keyPoints[$k];
            $p2 = $keyPoints[$k + 1];

            $segmentSteps = 15;
            $bearing = GeoMath::calculateBearing($p1, $p2);
            $normalBearing = fmod($bearing + 90.0, 360.0);

            for ($i = 0; $i <= $segmentSteps; $i++) {
                if ($k > 0 && $i === 0) {
                    continue;
                }

                $t = $i / $segmentSteps;
                $lat = $p1->getLatitude() + ($p2->getLatitude() - $p1->getLatitude()) * $t;
                $lng = $p1->getLongitude() + ($p2->getLongitude() - $p1->getLongitude()) * $t;

                $curveOffset = sin($t * M_PI) * 0.003 * ($seed === 1 ? 0.8 : ($seed === 2 ? -0.7 : 1.4));
                $latOffset = $curveOffset * cos(deg2rad($normalBearing));
                $lngOffset = $curveOffset * sin(deg2rad($normalBearing));

                $result[] = new Coordinates($lat + $latOffset, $lng + $lngOffset);
            }
        }

        return $result;
    }

    /**
     * Menghasilkan langkah manuver navigasi sintetis.
     */
    private function generateSyntheticSteps(
        array $coordinates,
        float $totalDistance,
        float $totalDuration,
        string $routeType
    ): array {
        $count = count($coordinates);
        if ($count < 2) {
            return [];
        }

        $steps = [];
        $streets = [
            RouteAlternative::TYPE_FASTEST => ['Jl. Pemuda', 'Jl. Jenderal Sudirman', 'Jl. M.H. Thamrin', 'Jl. Ahmad Yani'],
            RouteAlternative::TYPE_FUEL_EFFICIENT => ['Jl. Diponegoro', 'Jl. Veteran', 'Jl. Pahlawan', 'Jl. Gatot Subroto'],
            RouteAlternative::TYPE_ALLEY_ALTERNATIVE => ['Gang Mawar Indah', 'Jl. Lingkungan V', 'Gang Melati', 'Jalur Alternatif Warga']
        ][$routeType] ?? ['Jl. Utama', 'Jl. Lintas'];

        $maneuvers = [
            Maneuver::DEPART,
            Maneuver::TURN_LEFT,
            Maneuver::STRAIGHT,
            Maneuver::TURN_RIGHT,
            Maneuver::ARRIVE
        ];

        $stepDistance = $totalDistance / count($maneuvers);
        $stepDuration = $totalDuration / count($maneuvers);

        foreach ($maneuvers as $idx => $mType) {
            $coordIndex = (int) floor(($idx / count($maneuvers)) * ($count - 1));
            $coord = $coordinates[$coordIndex] ?? $coordinates[0];
            $street = $streets[$idx % count($streets)];

            $instruction = match ($mType) {
                Maneuver::DEPART => "Mulai perjalanan dari titik awal ke {$street}",
                Maneuver::TURN_LEFT => "Belok kiri ke {$street}",
                Maneuver::STRAIGHT => "Lurus terus di {$street} sejauh " . round($stepDistance) . " meter",
                Maneuver::TURN_RIGHT => "Belok kanan menuju {$street}",
                Maneuver::ARRIVE => "Tiba di lokasi tujuan perjalanan",
                default => "Lanjutkan di {$street}"
            };

            $steps[] = new RouteStep(
                $instruction,
                $stepDistance,
                $stepDuration,
                $street,
                $mType,
                $coord
            );
        }

        return $steps;
    }

    private function getSpeedForMode(string $mode, string $roadCategory): float
    {
        return match ($mode) {
            'foot' => 4.5,
            'motorcycle' => match ($roadCategory) {
                'main_road' => 40.0,
                'eco_road' => 35.0,
                'alley_road' => 28.0,
                default => 35.0
            },
            default => match ($roadCategory) {
                'main_road' => 45.0,
                'eco_road' => 38.0,
                'alley_road' => 20.0,
                default => 40.0
            }
        };
    }
}
