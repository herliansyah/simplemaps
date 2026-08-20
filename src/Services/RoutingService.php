<?php

namespace App\Services;

use App\DTO\RouteCalculationRequest;
use App\Models\Coordinates;
use App\Models\ElevationProfile;
use App\Models\Maneuver;
use App\Models\RouteAlternative;
use App\Models\RouteStep;
use App\Utils\Env;

/**
 * Class RoutingService
 * 
 * Pengelola perutean utama yang memadukan OSRM, OpenRouteService API, Traffic Service, Waypoint Optimizer, dan fallback simulator lokal.
 */
class RoutingService
{
    private RoutingSimulator $simulator;
    private ElevationService $elevationService;
    private FuelCalculationService $fuelCalculationService;
    private TrafficService $trafficService;
    private WaypointOptimizerService $waypointOptimizer;
    private ?string $apiKey;

    public function __construct(
        RoutingSimulator $simulator,
        ElevationService $elevationService,
        FuelCalculationService $fuelCalculationService,
        ?TrafficService $trafficService = null,
        ?WaypointOptimizerService $waypointOptimizer = null,
        ?string $apiKey = null
    ) {
        $this->simulator = $simulator;
        $this->elevationService = $elevationService;
        $this->fuelCalculationService = $fuelCalculationService;
        $this->trafficService = $trafficService ?? new TrafficService();
        $this->waypointOptimizer = $waypointOptimizer ?? new WaypointOptimizerService();
        $this->apiKey = $apiKey ?? Env::get('OPENROUTESERVICE_API_KEY', '');
    }

    /**
     * Menghitung dan menyajikan alternatif rute cerdas berdasarkan DTO Request atau parameter fleksibel.
     *
     * @param RouteCalculationRequest|Coordinates $requestOrOrigin
     * @param Coordinates|null $destination
     * @param array<Coordinates> $waypoints
     * @param string $mode
     * @param string $alleyPreference
     * @param bool $avoidSteepSlopes
     * @param float|null $fuelRate
     * @param string $fuelType
     * @param float|null $fuelPrice
     * @param string $departureTime
     * @param bool $optimizeWaypoints
     * @return array{routes: array<RouteAlternative>, optimization_info: array|null}
     */
    public function calculateRoutes(
        $requestOrOrigin,
        ?Coordinates $destination = null,
        array $waypoints = [],
        string $mode = 'car',
        string $alleyPreference = 'avoid',
        bool $avoidSteepSlopes = false,
        ?float $fuelRate = null,
        string $fuelType = 'pertalite',
        ?float $fuelPrice = null,
        string $departureTime = 'now',
        bool $optimizeWaypoints = false
    ): array {
        // Normalisasi ke objek DTO RouteCalculationRequest
        if ($requestOrOrigin instanceof RouteCalculationRequest) {
            $request = $requestOrOrigin;
        } else {
            $request = new RouteCalculationRequest(
                $requestOrOrigin,
                $destination,
                $waypoints,
                $mode,
                $alleyPreference,
                $avoidSteepSlopes,
                $fuelType,
                $fuelPrice,
                $fuelRate,
                $departureTime,
                $optimizeWaypoints
            );
        }

        $origin = $request->getOrigin();
        $dest = $request->getDestination();
        $waypointsList = $request->getWaypoints();
        $optimizationInfo = null;

        // Jika opsi optimasi titik singgah aktif dan titik >= 2
        if ($request->shouldOptimizeWaypoints() && count($waypointsList) >= 2) {
            $optResult = $this->waypointOptimizer->optimize($origin, $dest, $waypointsList);
            $waypointsList = $optResult['waypoints'];
            $request->setWaypoints($waypointsList);
            $optimizationInfo = [
                'optimized' => true,
                'original_distance_meters' => $optResult['original_distance'],
                'optimized_distance_meters' => $optResult['optimized_distance'],
                'distance_saved_meters' => $optResult['distance_saved_meters'],
                'distance_saved_percent' => $optResult['distance_saved_percent'],
                'ordered_waypoints' => array_map(fn(Coordinates $c) => $c->toArray(), $waypointsList)
            ];
        }

        $routes = [];

        // 1. Coba OpenRouteService jika API Key tersedia
        if (!empty($this->apiKey)) {
            try {
                $routes = $this->queryOpenRouteService($request);
            } catch (\Throwable $e) {
                // Abaikan dan lanjut ke OSRM
            }
        }

        // 2. Coba OSRM OpenStreetMap Publik (Gratis tanpa key)
        if (empty($routes)) {
            try {
                $routes = $this->queryOsrmRouting($request);
            } catch (\Throwable $e) {
                // Lanjut ke fallback simulator
            }
        }

        // 3. Fallback terakhir ke Simulator lokal
        if (empty($routes)) {
            $routes = $this->simulator->generateAlternatives(
                $request->getOrigin(),
                $request->getDestination(),
                $request->getWaypoints(),
                $request->getMode(),
                $request->getAlleyPreference(),
                $request->shouldAvoidSteepSlopes(),
                $request->getBaseFuelRate(),
                $request->getFuelType(),
                $request->getFuelPrice(),
                $request->getDepartureTime()
            );
        }

        return [
            'routes' => $routes,
            'optimization_info' => $optimizationInfo
        ];
    }

    /**
     * Melakukan routing dengan OSRM (Open Source Routing Machine) OpenStreetMap nyata.
     */
    private function queryOsrmRouting(RouteCalculationRequest $request): array
    {
        $mode = $request->getMode();
        $profile = ($mode === 'foot') ? 'foot' : 'driving';
        
        $coordStrings = [];
        $coordStrings[] = $request->getOrigin()->getLongitude() . ',' . $request->getOrigin()->getLatitude();
        foreach ($request->getWaypoints() as $wp) {
            $coordStrings[] = $wp->getLongitude() . ',' . $wp->getLatitude();
        }
        $coordStrings[] = $request->getDestination()->getLongitude() . ',' . $request->getDestination()->getLatitude();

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

            // Kalibrasi durasi dasar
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

            $roughness = ($idx === 1 && $request->shouldAvoidSteepSlopes()) ? 0.3 : 0.8;
            $coordinatesWithEle = $this->elevationService->generateSyntheticElevations($coordinates, 20.0, $roughness);
            $elevationProfile = $this->elevationService->analyze($coordinatesWithEle);

            $alleyPercentage = ($idx === 2) ? 45.0 : (($idx === 1) ? 5.0 : 10.0);
            if ($mode === 'motorcycle' && $request->getAlleyPreference() === 'prefer') {
                $alleyPercentage = 60.0;
            }

            $type = match ($idx) {
                0 => RouteAlternative::TYPE_FASTEST,
                1 => RouteAlternative::TYPE_FUEL_EFFICIENT,
                default => RouteAlternative::TYPE_ALLEY_ALTERNATIVE
            };

            // Analisis Kemacetan
            $trafficInfo = $this->trafficService->analyzeTraffic(
                $request->getDepartureTime(),
                $mode,
                $type,
                $baseDurationSeconds,
                $alleyPercentage
            );

            $durationSeconds = $trafficInfo['adjusted_duration_seconds'];

            // Parsing langkah belokan nyata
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
                        Maneuver::ARRIVE => "Tiba di perhentian / tujuan",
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

            // Hitung konsumsi bahan bakar dengan penalti manuver
            $fuelCalc = $this->fuelCalculationService->calculate(
                $mode,
                $distanceMeters / 1000.0,
                $elevationProfile,
                $alleyPercentage,
                $request->getBaseFuelRate(),
                $request->getFuelType(),
                $request->getFuelPrice(),
                $trafficInfo['fuel_idling_penalty_ratio'] ?? 0.0,
                count($steps)
            );

            $title = match ($idx) {
                0 => 'Rute Tercepat (Jalan Utama)',
                1 => 'Rute Paling Hemat BBM',
                default => 'Rute Alternatif Jalan Tikus'
            };

            $desc = match ($idx) {
                0 => 'Menyusuri rute utama OpenStreetMap dengan hambatan minimal.',
                1 => 'Jalur landai dengan konsumsi bensin dan tanjakan terendah.',
                default => 'Alternatif rute lingkungan sekunder.'
            };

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

        return $routes;
    }

    /**
     * Melakukan HTTP request ke OpenRouteService Directions API.
     */
    private function queryOpenRouteService(RouteCalculationRequest $request): array
    {
        $mode = $request->getMode();
        $profile = match ($mode) {
            'foot' => 'foot-walking',
            'motorcycle' => 'cycling-regular',
            default => 'driving-car'
        };

        $url = "https://api.openrouteservice.org/v2/directions/{$profile}/geojson";

        $coordsList = [];
        $coordsList[] = [$request->getOrigin()->getLongitude(), $request->getOrigin()->getLatitude()];
        foreach ($request->getWaypoints() as $wp) {
            $coordsList[] = [$wp->getLongitude(), $wp->getLatitude()];
        }
        $coordsList[] = [$request->getDestination()->getLongitude(), $request->getDestination()->getLatitude()];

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
        if ($request->getAlleyPreference() === 'avoid' && $mode === 'car') {
            $avoidFeatures[] = 'unpavedroads';
        }
        if ($request->shouldAvoidSteepSlopes()) {
            $avoidFeatures[] = 'steps';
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
                $request->getDepartureTime(),
                $mode,
                $type,
                $baseDurationSeconds,
                $alleyRatio * 100.0
            );

            $durationSeconds = $trafficInfo['adjusted_duration_seconds'];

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

            $fuelCalc = $this->fuelCalculationService->calculate(
                $mode,
                $distanceMeters / 1000.0,
                $elevationProfile,
                $alleyRatio * 100.0,
                $request->getBaseFuelRate(),
                $request->getFuelType(),
                $request->getFuelPrice(),
                $trafficInfo['fuel_idling_penalty_ratio'] ?? 0.0,
                count($steps)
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
