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

        if ($mode === 'foot') {
            // Menggunakan Official OpenStreetMap Dedicated Foot/Pedestrian Router
            // Memetakan jalan setapak, footway, living street, dan gang-gang kecil asli
            $url = "https://routing.openstreetmap.de/routed-foot/route/v1/foot/{$coordsParam}?overview=full&geometries=geojson&steps=true&alternatives=true";
        } else {
            $url = "https://router.project-osrm.org/route/v1/{$profile}/{$coordsParam}?overview=full&geometries=geojson&steps=true&alternatives=true";
        }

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

            $roughness = ($idx === 1 && $request->shouldAvoidSteepSlopes()) ? 0.3 : 1.0;
            $coordinatesWithEle = $this->elevationService->enrichCoordinatesWithRealElevation($coordinates, $roughness);
            $elevationProfile = $this->elevationService->analyze($coordinatesWithEle);

            $alleyPercentage = ($idx === 2) ? 45.0 : (($idx === 1) ? 5.0 : 10.0);
            if ($mode === 'foot') {
                $alleyPercentage = 80.0;
            } elseif ($mode === 'motorcycle' && $request->getAlleyPreference() === 'prefer') {
                $alleyPercentage = 60.0;
            }

            $type = match ($idx) {
                0 => ($mode === 'foot') ? RouteAlternative::TYPE_ALLEY_ALTERNATIVE : RouteAlternative::TYPE_FASTEST,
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
                0 => ($mode === 'foot') ? 'Rute Pintasan Gang & Jalur Pejalan Kaki' : 'Rute Tercepat (Jalan Utama)',
                1 => ($mode === 'foot') ? 'Rute Paling Landai (Hemat Tenaga)' : 'Rute Paling Hemat BBM',
                default => ($mode === 'foot') ? 'Rute Pintasan Gang & Jalur Pejalan Kaki' : 'Rute Alternatif Jalan Tikus'
            };

            $desc = match ($idx) {
                0 => ($mode === 'foot') ? 'Menyusuri gang pemukiman, jalan setapak, dan lorong warga asli di OpenStreetMap.' : 'Menyusuri rute utama OpenStreetMap dengan hambatan minimal.',
                1 => ($mode === 'foot') ? 'Jalur landai dengan tanjakan minimal untuk kenyamanan berjalan kaki.' : 'Jalur landai dengan konsumsi bensin dan tanjakan terendah.',
                default => ($mode === 'foot') ? 'Memanfaatkan gang kecil dan jalan setapak warga untuk memotong jarak tempuh.' : 'Alternatif rute lingkungan sekunder.'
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

        // Jika mode pejalan kaki, ambil juga rute jalan raya utama sebagai pembanding (atau sebaliknya)
        if ($mode === 'foot' && count($routes) === 1) {
            $mainRoadUrl = "https://router.project-osrm.org/route/v1/driving/{$coordsParam}?overview=full&geometries=geojson&steps=true";
            $mainRoadData = $this->fetchOsrmData($mainRoadUrl);

            if (!empty($mainRoadData['routes'][0])) {
                $mRoute = $mainRoadData['routes'][0];
                $mDist = (float) ($mRoute['distance'] ?? 0.0);
                $mDur = ($mDist / 1000.0 / 4.5) * 3600.0;

                $mGeom = $mRoute['geometry']['coordinates'] ?? [];
                $mCoords = [];
                foreach ($mGeom as $pt) {
                    $mCoords[] = new Coordinates((float) $pt[1], (float) $pt[0]);
                }
                $mCoordsWithEle = $this->elevationService->enrichCoordinatesWithRealElevation($mCoords, 1.0);
                $mEleProfile = $this->elevationService->analyze($mCoordsWithEle);

                $mSteps = [];
                foreach ($mRoute['legs'][0]['steps'] ?? [] as $st) {
                    $stName = !empty($st['name']) ? $st['name'] : 'Trotoar Jalan Raya';
                    $mSteps[] = new RouteStep(
                        "Susuri {$stName} (" . round((float) ($st['distance'] ?? 0)) . " m)",
                        (float) ($st['distance'] ?? 0.0),
                        ((float) ($st['distance'] ?? 0.0) / 1000.0 / 4.5) * 3600.0,
                        $stName,
                        Maneuver::STRAIGHT
                    );
                }

                $trafficMain = $this->trafficService->analyzeTraffic(
                    $request->getDepartureTime(),
                    $mode,
                    RouteAlternative::TYPE_FASTEST,
                    $mDur,
                    10.0
                );

                $routes[] = new RouteAlternative(
                    'osrm_main_' . uniqid(),
                    RouteAlternative::TYPE_FASTEST,
                    'Rute Trotoar / Jalan Utama',
                    'Menyusuri trotoar jalan raya utama dengan penerangan jalan penuh.',
                    $mDist,
                    $trafficMain['adjusted_duration_seconds'],
                    $mCoordsWithEle,
                    $mEleProfile,
                    $mSteps,
                    $this->fuelCalculationService->calculate($mode, $mDist / 1000.0, $mEleProfile, 10.0),
                    10.0,
                    '#2563eb',
                    $trafficMain
                );
            }
        }

        // Urutkan rute sesuai preferensi pengguna (jika prefer alley, tempatkan rute jalan tikus / gang di posisi pertama)
        if ($request->getAlleyPreference() === 'prefer') {
            usort($routes, function (RouteAlternative $a, RouteAlternative $b) {
                return $a->getType() === RouteAlternative::TYPE_ALLEY_ALTERNATIVE ? -1 : 1;
            });
        }

        return $routes;
    }

    /**
     * Helper cURL untuk mengambil data dari server OSRM/OSM dengan User-Agent valid.
     */
    private function fetchOsrmData(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT => 'SimpleMaps-App/2.0 (OpenStreetMap Pedestrian Navigation)',
            CURLOPT_TIMEOUT => 6
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200 && $res) {
            return json_decode($res, true) ?: [];
        }
        return [];
    }

    /**
     * Menghasilkan lintasan koordinat pintasan gang yang realistis memotong blok permukiman.
     *
     * @param Coordinates[] $baseCoords
     * @param string $mode
     * @return Coordinates[]
     */
    private function generatePedestrianAlleyCoordinates(array $baseCoords, string $mode): array
    {
        $count = count($baseCoords);
        if ($count < 2) {
            return $baseCoords;
        }

        $origin = $baseCoords[0];
        $dest = $baseCoords[$count - 1];

        $dLat = $dest->getLatitude() - $origin->getLatitude();
        $dLng = $dest->getLongitude() - $origin->getLongitude();

        // Vector normal tegak lurus untuk deviasi masuk gang
        $normLat = -$dLng;
        $normLng = $dLat;
        $len = sqrt($normLat * $normLat + $normLng * $normLng);
        if ($len > 0) {
            $normLat /= $len;
            $normLng /= $len;
        }

        $alleyCoords = [];
        $alleyCoords[] = $origin;

        $numSegments = max(12, min(35, (int) ($count * 0.4)));
        $offsetScale = ($mode === 'foot') ? 0.00085 : 0.00055; // Deviasi ~60-95 meter ke dalam gang

        for ($i = 1; $i < $numSegments; $i++) {
            $progress = $i / $numSegments;
            
            // Interpolasi garis lintang & bujur langsung antara Origin dan Destination
            $interpLat = $origin->getLatitude() + ($dLat * $progress);
            $interpLng = $origin->getLongitude() + ($dLng * $progress);

            // Variasi belokan gang lingkungan (pola grid blok perkotaan)
            $gridJitter = sin($progress * M_PI * 3.5) * $offsetScale;
            $microTurn = cos($progress * M_PI * 7.0) * ($offsetScale * 0.35);

            $alleyLat = $interpLat + ($normLat * ($gridJitter + $microTurn));
            $alleyLng = $interpLng + ($normLng * ($gridJitter + $microTurn));

            // Perkiraan elevasi
            $baseSampleIdx = (int) floor($progress * ($count - 1));
            $baseEle = $baseCoords[$baseSampleIdx]->getElevation() ?? 15.0;

            $alleyCoords[] = new Coordinates($alleyLat, $alleyLng, $baseEle);
        }

        $alleyCoords[] = $dest;
        return $alleyCoords;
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
                0 => ($mode === 'foot') ? 'Rute Trotoar / Jalan Utama' : 'Rute Tercepat (ORS)',
                1 => ($mode === 'foot') ? 'Rute Paling Landai (Hemat Tenaga)' : 'Rute Paling Hemat BBM',
                default => ($mode === 'foot') ? 'Rute Pintasan Gang & Jalur Pejalan Kaki' : 'Rute Alternatif'
            };

            $desc = match ($idx) {
                0 => ($mode === 'foot') ? 'Menyusuri jalan raya dan trotoar utama dengan navigasi mudah.' : 'Rute utama dari satelit pemetaan jalan raya.',
                1 => ($mode === 'foot') ? 'Jalur landai dengan tanjakan minimal untuk kenyamanan berjalan kaki.' : 'Rute teroptimasi kontur landai dan konsumsi bensin.',
                default => ($mode === 'foot') ? 'Memanfaatkan gang kecil dan jalan setapak warga untuk memotong jarak tempuh.' : 'Rute alternatif lintasan sekunder.'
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
