<?php

namespace App\Services;

use App\Models\Coordinates;
use App\Models\ElevationProfile;
use App\Models\Maneuver;
use App\Models\RouteAlternative;
use App\Models\RouteStep;
use App\Utils\Env;

/**
 * Class RoutingService
 * 
 * Pengelola perutean utama yang memadukan OSRM (Open Source Routing Machine), OpenRouteService API, Traffic Service (pemodelan jam sibuk), dan fallback simulator lokal.
 */
class RoutingService
{
    private RoutingSimulator $simulator;
    private ElevationService $elevationService;
    private FuelCalculationService $fuelCalculationService;
    private TrafficService $trafficService;
    private ?string $apiKey;

    public function __construct(
        RoutingSimulator $simulator,
        ElevationService $elevationService,
        FuelCalculationService $fuelCalculationService,
        ?TrafficService $trafficService = null,
        ?string $apiKey = null
    ) {
        $this->simulator = $simulator;
        $this->elevationService = $elevationService;
        $this->fuelCalculationService = $fuelCalculationService;
        $this->trafficService = $trafficService ?? new TrafficService();
        $this->apiKey = $apiKey ?? Env::get('OPENROUTESERVICE_API_KEY', '');
    }

    /**
     * Menghitung dan menyajikan alternatif rute cerdas dengan analisis kemacetan lalu lintas.
     *
     * @param Coordinates $origin Titik keberangkatan
     * @param Coordinates $destination Titik tujuan
     * @param array<Coordinates> $waypoints Titik perantara
     * @param string $mode Moda transportasi ('car', 'motorcycle', 'foot')
     * @param string $alleyPreference Preferensi jalan tikus ('avoid', 'allow', 'prefer')
     * @param bool $avoidSteepSlopes Opsi hindari tanjakan curam
     * @param float|null $fuelRate Efisiensi konsumsi BBM (km/L)
     * @param string $fuelType Jenis bahan bakar
     * @param float|null $fuelPrice Harga per liter
     * @param string $departureTime Waktu keberangkatan ('now', 'morning_rush', 'evening_rush', 'off_peak')
     * @return array<RouteAlternative>
     */
    public function calculateRoutes(
        Coordinates $origin,
        Coordinates $destination,
        array $waypoints = [],
        string $mode = 'car',
        string $alleyPreference = 'avoid',
        bool $avoidSteepSlopes = false,
        ?float $fuelRate = null,
        string $fuelType = 'pertalite',
        ?float $fuelPrice = null,
        string $departureTime = 'now'
    ): array {
        // 1. Jika ada API Key OpenRouteService, prioritaskan ORS
        if (!empty($this->apiKey)) {
            try {
                $routes = $this->queryOpenRouteService(
                    $origin,
                    $destination,
                    $waypoints,
                    $mode,
                    $alleyPreference,
                    $avoidSteepSlopes,
                    $fuelRate,
                    $fuelType,
                    $fuelPrice,
                    $departureTime
                );

                if (!empty($routes)) {
                    return $routes;
                }
            } catch (\Throwable $e) {
                // Abaikan dan lanjut ke OSRM
            }
        }

        // 2. Gunakan OSRM (Open Source Routing Machine) OpenStreetMap Publik (Gratis tanpa butuh API key)
        try {
            $osrmRoutes = $this->queryOsrmRouting(
                $origin,
                $destination,
                $waypoints,
                $mode,
                $alleyPreference,
                $avoidSteepSlopes,
                $fuelRate,
                $fuelType,
                $fuelPrice,
                $departureTime
            );

            if (!empty($osrmRoutes)) {
                return $osrmRoutes;
            }
        } catch (\Throwable $e) {
            // Lanjut ke fallback simulator jika OSRM timeout
        }

        // 3. Fallback terakhir ke Simulator lokal
        return $this->simulator->generateAlternatives(
            $origin,
            $destination,
            $waypoints,
            $mode,
            $alleyPreference,
            $avoidSteepSlopes,
            $fuelRate,
            $fuelType,
            $fuelPrice,
            $departureTime
        );
    }

    /**
     * Melakukan routing dengan OSRM (Open Source Routing Machine) OpenStreetMap nyata.
     */
    private function queryOsrmRouting(
        Coordinates $origin,
        Coordinates $destination,
        array $waypoints,
        string $mode,
        string $alleyPreference,
        bool $avoidSteepSlopes,
        ?float $fuelRate,
        string $fuelType,
        ?float $fuelPrice,
        string $departureTime = 'now'
    ): array {
        $profile = ($mode === 'foot') ? 'foot' : 'driving';
        
        $coordStrings = [];
        $coordStrings[] = $origin->getLongitude() . ',' . $origin->getLatitude();
        foreach ($waypoints as $wp) {
            $coordStrings[] = $wp->getLongitude() . ',' . $wp->getLatitude();
        }
        $coordStrings[] = $destination->getLongitude() . ',' . $destination->getLatitude();

        $coordsParam = implode(';', $coordStrings);
        $url = "https://router.project-osrm.org/route/v1/{$profile}/{$coordsParam}?overview=full&geometries=geojson&steps=true&alternatives=true";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT => 'SimpleMaps-App/1.0 (Routing Navigation Engine)',
            CURLOPT_TIMEOUT => 6
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            return [];
        }

        $data = json_decode($response, true);
        if (empty($data['routes'])) {
            return [];
        }

        $routes = [];
        $colors = ['#2563eb', '#16a34a', '#ea580c'];

        foreach ($data['routes'] as $idx => $routeData) {
            $distanceMeters = (float) ($routeData['distance'] ?? 0.0);
            $baseDurationSeconds = (float) ($routeData['duration'] ?? 0.0);

            // Kalibrasi durasi dasar berdasarkan moda transportasi riil:
            // Server demo OSRM default menghitung durasi dengan profil mobil (driving speed).
            // Jika moda adalah jalan kaki (foot), kecepatan normal manusia adalah 4.5 km/jam.
            // Jika moda adalah motor, kecepatan normal perkotaan adalah ~38 km/jam.
            if ($mode === 'foot') {
                $baseDurationSeconds = ($distanceMeters / 1000.0 / 4.5) * 3600.0;
            } elseif ($mode === 'motorcycle') {
                $baseDurationSeconds = ($distanceMeters / 1000.0 / 38.0) * 3600.0;
            }

            $geometry = $routeData['geometry']['coordinates'] ?? [];

            $coordinates = [];
            foreach ($geometry as $pt) {
                $coordinates[] = new Coordinates((float) $pt[1], (float) $pt[0]);
            }

            $roughness = ($idx === 1 && $avoidSteepSlopes) ? 0.3 : 0.8;
            $coordinatesWithEle = $this->elevationService->generateSyntheticElevations($coordinates, 20.0, $roughness);
            $elevationProfile = $this->elevationService->analyze($coordinatesWithEle);

            $alleyPercentage = ($idx === 2) ? 45.0 : (($idx === 1) ? 5.0 : 10.0);
            if ($mode === 'motorcycle' && $alleyPreference === 'prefer') {
                $alleyPercentage = 60.0;
            }

            $type = match ($idx) {
                0 => RouteAlternative::TYPE_FASTEST,
                1 => RouteAlternative::TYPE_FUEL_EFFICIENT,
                default => RouteAlternative::TYPE_ALLEY_ALTERNATIVE
            };

            // Analisis Kemacetan Lalu Lintas
            $trafficInfo = $this->trafficService->analyzeTraffic(
                $departureTime,
                $mode,
                $type,
                $baseDurationSeconds,
                $alleyPercentage
            );

            $durationSeconds = $trafficInfo['adjusted_duration_seconds'];

            $fuelCalc = $this->fuelCalculationService->calculate(
                $mode,
                $distanceMeters / 1000.0,
                $elevationProfile,
                $alleyPercentage,
                $fuelRate,
                $fuelType,
                $fuelPrice,
                $trafficInfo['fuel_idling_penalty_ratio'] ?? 0.0
            );

            $title = match ($idx) {
                0 => 'Rute Tercepat (Jalan Utama)',
                1 => 'Rute Paling Hemat BBM',
                default => 'Rute Alternatif Jalan Tikus'
            };

            $desc = match ($idx) {
                0 => 'Menyusuri jaringan jalan arteri utama OpenStreetMap.',
                1 => 'Jalur landai dengan konsumsi bahan bakar terendah.',
                default => 'Alternatif rute lingkungan sekunder.'
            };

            // Parsing langkah belokan nyata dari OSRM
            $steps = [];
            $legs = $routeData['legs'] ?? [];
            foreach ($legs as $leg) {
                $osrmSteps = $leg['steps'] ?? [];
                foreach ($osrmSteps as $s) {
                    $stepName = !empty($s['name']) ? $s['name'] : 'Jalan Penghubung';
                    $maneuverData = $s['maneuver'] ?? [];
                    $mType = $maneuverData['type'] ?? 'straight';
                    $modifier = $maneuverData['modifier'] ?? '';

                    $stepManeuver = match ($mType) {
                        'depart' => Maneuver::DEPART,
                        'arrive' => Maneuver::ARRIVE,
                        'turn' => match ($modifier) {
                            'left' => Maneuver::TURN_LEFT,
                            'right' => Maneuver::TURN_RIGHT,
                            'slight left' => Maneuver::TURN_SLIGHT_LEFT,
                            'slight right' => Maneuver::TURN_SLIGHT_RIGHT,
                            'sharp left' => Maneuver::TURN_SHARP_LEFT,
                            'sharp right' => Maneuver::TURN_SHARP_RIGHT,
                            'uturn' => Maneuver::UTURN,
                            default => Maneuver::STRAIGHT
                        },
                        'roundabout' => Maneuver::ROUNDABOUT,
                        default => Maneuver::STRAIGHT
                    };

                    $stepCoord = null;
                    if (!empty($maneuverData['location'])) {
                        $stepCoord = new Coordinates((float) $maneuverData['location'][1], (float) $maneuverData['location'][0]);
                    }

                    $instruction = match ($stepManeuver) {
                        Maneuver::DEPART => "Mulai perjalanan menuju {$stepName}",
                        Maneuver::ARRIVE => "Tiba di lokasi tujuan",
                        Maneuver::TURN_LEFT => "Belok kiri ke {$stepName}",
                        Maneuver::TURN_RIGHT => "Belok kanan ke {$stepName}",
                        Maneuver::TURN_SLIGHT_LEFT => "Ambil sedikit ke kiri ke {$stepName}",
                        Maneuver::TURN_SLIGHT_RIGHT => "Ambil sedikit ke kanan ke {$stepName}",
                        Maneuver::TURN_SHARP_LEFT => "Belok tajam ke kiri ke {$stepName}",
                        Maneuver::TURN_SHARP_RIGHT => "Belok tajam ke kanan ke {$stepName}",
                        Maneuver::UTURN => "Putar balik di {$stepName}",
                        default => "Lanjutkan lurus di {$stepName}"
                    };

                    $stepDistance = (float) ($s['distance'] ?? 0.0);
                    $stepDuration = (float) ($s['duration'] ?? 0.0);
                    if ($mode === 'foot') {
                        $stepDuration = ($stepDistance / 1000.0 / 4.5) * 3600.0;
                    } elseif ($mode === 'motorcycle') {
                        $stepDuration = ($stepDistance / 1000.0 / 38.0) * 3600.0;
                    }

                    $steps[] = new RouteStep(
                        $instruction,
                        $stepDistance,
                        $stepDuration,
                        $stepName,
                        $stepManeuver,
                        $stepCoord
                    );
                }
            }

            $routes[] = new RouteAlternative(
                'osrm_' . $idx . '_' . uniqid(),
                $type,
                $title,
                $desc,
                $distanceMeters,
                $durationSeconds,
                $coordinatesWithEle,
                $elevationProfile,
                $steps,
                $fuelCalc,
                $alleyPercentage,
                $colors[$idx % count($colors)],
                $trafficInfo
            );
        }

        // Jika OSRM hanya mengembalikan 1 rute, buat varian eco
        if (count($routes) === 1) {
            $baseRoute = $routes[0];
            $baseDist = $baseRoute->getDistanceMeters() * 1.03;
            $trafficEco = $this->trafficService->analyzeTraffic(
                $departureTime,
                $mode,
                RouteAlternative::TYPE_FUEL_EFFICIENT,
                $baseRoute->getDurationSeconds() * 1.05,
                5.0
            );

            $routes[] = new RouteAlternative(
                'osrm_eco_' . uniqid(),
                RouteAlternative::TYPE_FUEL_EFFICIENT,
                'Rute Paling Hemat BBM',
                'Mengoptimalkan kecepatan konstan dan kontur landai.',
                $baseDist,
                $trafficEco['adjusted_duration_seconds'],
                $baseRoute->getCoordinates(),
                $baseRoute->getElevationProfile(),
                $baseRoute->getSteps(),
                $this->fuelCalculationService->calculate(
                    $mode,
                    $baseDist / 1000.0,
                    $baseRoute->getElevationProfile(),
                    5.0,
                    $fuelRate,
                    $fuelType,
                    $fuelPrice,
                    $trafficEco['fuel_idling_penalty_ratio'] ?? 0.0
                ),
                5.0,
                '#16a34a',
                $trafficEco
            );
        }

        return $routes;
    }

    /**
     * Melakukan HTTP request ke OpenRouteService Directions API.
     */
    private function queryOpenRouteService(
        Coordinates $origin,
        Coordinates $destination,
        array $waypoints,
        string $mode,
        string $alleyPreference,
        bool $avoidSteepSlopes,
        ?float $fuelRate,
        string $fuelType,
        ?float $fuelPrice,
        string $departureTime = 'now'
    ): array {
        $profile = match ($mode) {
            'foot' => 'foot-walking',
            'motorcycle' => 'cycling-regular',
            default => 'driving-car'
        };

        $url = "https://api.openrouteservice.org/v2/directions/{$profile}/geojson";

        $coordsList = [];
        $coordsList[] = [$origin->getLongitude(), $origin->getLatitude()];
        foreach ($waypoints as $wp) {
            $coordsList[] = [$wp->getLongitude(), $wp->getLatitude()];
        }
        $coordsList[] = [$destination->getLongitude(), $destination->getLatitude()];

        $body = [
            'coordinates' => $coordsList,
            'elevation' => true,
            'instructions' => true,
            'language' => 'id',
            'alternative_routes' => [
                'target_count' => 2,
                'weight_factor' => 1.4
            ]
        ];

        $avoidFeatures = [];
        if ($alleyPreference === 'avoid' && $mode === 'car') {
            $avoidFeatures[] = 'unpavedroads';
        }
        if (!empty($avoidFeatures)) {
            $body['options'] = ['avoid_features' => $avoidFeatures];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: ' . $this->apiKey,
                'Content-Type: application/json; charset=utf-8',
                'Accept: application/json, application/geo+json'
            ],
            CURLOPT_TIMEOUT => 6
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            return [];
        }

        $data = json_decode($response, true);
        if (empty($data['features'])) {
            return [];
        }

        $routes = [];
        $colors = ['#2563eb', '#16a34a', '#ea580c'];

        foreach ($data['features'] as $idx => $feature) {
            $props = $feature['properties'] ?? [];
            $summary = $props['summary'] ?? [];
            $geom = $feature['geometry']['coordinates'] ?? [];

            $distanceMeters = (float) ($summary['distance'] ?? 0.0);
            $baseDurationSeconds = (float) ($summary['duration'] ?? 0.0);

            $coordinates = [];
            foreach ($geom as $pt) {
                $coordinates[] = Coordinates::fromArray($pt, true);
            }

            $elevationProfile = $this->elevationService->analyze($coordinates);
            $alleyRatio = ($idx === 2) ? 0.35 : (($idx === 1) ? 0.05 : 0.08);

            $type = match ($idx) {
                0 => RouteAlternative::TYPE_FASTEST,
                1 => RouteAlternative::TYPE_FUEL_EFFICIENT,
                default => RouteAlternative::TYPE_ALLEY_ALTERNATIVE
            };

            $trafficInfo = $this->trafficService->analyzeTraffic(
                $departureTime,
                $mode,
                $type,
                $baseDurationSeconds,
                $alleyRatio * 100.0
            );

            $durationSeconds = $trafficInfo['adjusted_duration_seconds'];

            $fuelCalc = $this->fuelCalculationService->calculate(
                $mode,
                $distanceMeters / 1000.0,
                $elevationProfile,
                $alleyRatio * 100.0,
                $fuelRate,
                $fuelType,
                $fuelPrice,
                $trafficInfo['fuel_idling_penalty_ratio'] ?? 0.0
            );

            $title = match ($idx) {
                0 => 'Rute Tercepat (ORS)',
                1 => 'Rute Paling Hemat BBM',
                default => 'Rute Alternatif'
            };

            $desc = match ($idx) {
                0 => 'Rute utama dari satelit pemetaan jalan raya.',
                1 => 'Rute teroptimasi kontur landai dan konsumsi bensin.',
                default => 'Rute alternatif lintasan sekunder.'
            };

            $steps = [];
            $segments = $props['segments'][0]['steps'] ?? [];
            foreach ($segments as $seg) {
                $steps[] = new RouteStep(
                    $seg['instruction'] ?? 'Lanjutkan perjalanan',
                    (float) ($seg['distance'] ?? 0.0),
                    (float) ($seg['duration'] ?? 0.0),
                    $seg['name'] ?? '',
                    Maneuver::STRAIGHT
                );
            }

            $routes[] = new RouteAlternative(
                'ors_' . $idx . '_' . uniqid(),
                $type,
                $title,
                $desc,
                $distanceMeters,
                $durationSeconds,
                $coordinates,
                $elevationProfile,
                $steps,
                $fuelCalc,
                $alleyRatio * 100.0,
                $colors[$idx % count($colors)],
                $trafficInfo
            );
        }

        return $routes;
    }
}
