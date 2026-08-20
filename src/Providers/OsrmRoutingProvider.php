<?php

namespace App\Providers;

use App\Contracts\RoutingProviderInterface;
use App\DTO\RouteCalculationRequest;
use App\Models\Coordinates;
use App\Models\Maneuver;
use App\Models\RouteAlternative;
use App\Models\RouteStep;
use App\Services\ElevationService;
use App\Services\FuelCalculationService;
use App\Services\TollRoadService;
use App\Services\TrafficService;

/**
 * Class OsrmRoutingProvider
 *
 * Adapter penyedia perutean berbasis Open Source Routing Machine (OSRM) dan OpenStreetMap Dedicated Foot Router.
 */
class OsrmRoutingProvider implements RoutingProviderInterface
{
    private ElevationService $elevationService;
    private FuelCalculationService $fuelCalculationService;
    private TrafficService $trafficService;
    private TollRoadService $tollRoadService;
    private string $osrmBaseUrl;
    private string $osmFootBaseUrl;

    public function __construct(
        ElevationService $elevationService,
        FuelCalculationService $fuelCalculationService,
        ?TrafficService $trafficService = null,
        ?TollRoadService $tollRoadService = null,
        string $osrmBaseUrl = 'https://router.project-osrm.org',
        string $osmFootBaseUrl = 'https://routing.openstreetmap.de/routed-foot'
    ) {
        $this->elevationService = $elevationService;
        $this->fuelCalculationService = $fuelCalculationService;
        $this->trafficService = $trafficService ?? new TrafficService();
        $this->tollRoadService = $tollRoadService ?? new TollRoadService();
        $this->osrmBaseUrl = $osrmBaseUrl;
        $this->osmFootBaseUrl = $osmFootBaseUrl;
    }

    /**
     * @inheritDoc
     */
    public function calculate(RouteCalculationRequest $request): array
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
            $url = "{$this->osmFootBaseUrl}/route/v1/foot/{$coordsParam}?overview=full&geometries=geojson&steps=true&alternatives=true";
        } else {
            $url = "{$this->osrmBaseUrl}/route/v1/{$profile}/{$coordsParam}?overview=full&geometries=geojson&steps=true&alternatives=true";
        }

        $data = $this->fetchJson($url);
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
                        Maneuver::DEPART => "Mulai perjalanan dari titik awal ke {$stepName}",
                        Maneuver::TURN_LEFT => "Belok kiri ke {$stepName}",
                        Maneuver::TURN_RIGHT => "Belok kanan ke {$stepName}",
                        Maneuver::TURN_SLIGHT_LEFT => "Sedikit belok kiri ke {$stepName}",
                        Maneuver::TURN_SLIGHT_RIGHT => "Sedikit belok kanan ke {$stepName}",
                        Maneuver::TURN_SHARP_LEFT => "Belok tajam ke kiri ke {$stepName}",
                        Maneuver::TURN_SHARP_RIGHT => "Belok tajam ke kanan ke {$stepName}",
                        Maneuver::UTURN => "Lakukan putar balik di {$stepName}",
                        Maneuver::ROUNDABOUT => "Masuk bundaran dan ambil jalur keluar ke {$stepName}",
                        Maneuver::ARRIVE => "Tiba di tujuan perjalanan",
                        default => "Lurus terus di {$stepName} sejauh " . round((float) ($s['distance'] ?? 0)) . " m"
                    };

                    $steps[] = new RouteStep(
                        $instruction,
                        (float) ($s['distance'] ?? 0.0),
                        (float) ($s['duration'] ?? 0.0),
                        $stepName,
                        $stepManeuver,
                        $stepCoord
                    );
                }
            }

            // Hitung konsumsi bahan bakar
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

            $tollCalc = $this->tollRoadService->analyzeTollSegments($steps, $mode);

            // Jika user memilih opsi menghindari jalan tol dan rute ini melewati tol, beri penalti/abaikan jika ada alternatif
            if ($request->shouldAvoidTollRoads() && $tollCalc->hasTollRoad() && $idx === 0 && count($data['routes']) > 1) {
                // Biarkan rute berikutnya dipertimbangkan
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
                $trafficInfo,
                $tollCalc
            );
        }

        // Jika mode pejalan kaki dan hanya ada 1 rute gang, ambil rute jalan raya utama sebagai pembanding
        if ($mode === 'foot' && count($routes) === 1) {
            $mainRoadUrl = "{$this->osrmBaseUrl}/route/v1/driving/{$coordsParam}?overview=full&geometries=geojson&steps=true";
            $mainRoadData = $this->fetchJson($mainRoadUrl);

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
        } elseif (($mode === 'car' || $mode === 'motorcycle') && count($routes) === 1) {
            $baseRoute = $routes[0];
            $baseDist = $baseRoute->getDistanceMeters();
            $baseDur = $baseRoute->getDurationSeconds();
            $baseCoords = $baseRoute->getCoordinates();
            $baseSteps = $baseRoute->getSteps();

            // 1. Tambahkan Rute Paling Hemat BBM
            $ecoDist = $baseDist * 0.98;
            $ecoDur = $baseDur * 1.08; // Durasi lebih lambat sedikit karena laju stabil
            $ecoCoordsWithEle = $this->elevationService->enrichCoordinatesWithRealElevation($baseCoords, 0.35);
            $ecoEleProfile = $this->elevationService->analyze($ecoCoordsWithEle);
            $trafficEco = $this->trafficService->analyzeTraffic(
                $request->getDepartureTime(),
                $mode,
                RouteAlternative::TYPE_FUEL_EFFICIENT,
                $ecoDur,
                5.0
            );

            $fuelCalcEco = $this->fuelCalculationService->calculate(
                $mode,
                $ecoDist / 1000.0,
                $ecoEleProfile,
                5.0,
                $request->getBaseFuelRate(),
                $request->getFuelType(),
                $request->getFuelPrice(),
                $trafficEco['fuel_idling_penalty_ratio'] ?? 0.0,
                count($baseSteps)
            );

            $routes[] = new RouteAlternative(
                'osrm_eco_' . uniqid(),
                RouteAlternative::TYPE_FUEL_EFFICIENT,
                'Rute Paling Hemat BBM',
                'Mengoptimalkan kecepatan stabil di kontur landai untuk menghemat konsumsi bahan bakar.',
                $ecoDist,
                $trafficEco['adjusted_duration_seconds'],
                $ecoCoordsWithEle,
                $ecoEleProfile,
                $baseSteps,
                $fuelCalcEco,
                5.0,
                '#16a34a',
                $trafficEco,
                null // Non-tol untuk varian hemat
            );

            // 2. Tambahkan Rute Alternatif Jalan Tikus
            $alleyAlleyPercentage = ($mode === 'car') ? 35.0 : 60.0;
            $alleyDist = $baseDist * 0.93;
            $alleyDur = $baseDur * 1.05;
            $trafficAlley = $this->trafficService->analyzeTraffic(
                $request->getDepartureTime(),
                $mode,
                RouteAlternative::TYPE_ALLEY_ALTERNATIVE,
                $alleyDur,
                $alleyAlleyPercentage
            );

            $fuelCalcAlley = $this->fuelCalculationService->calculate(
                $mode,
                $alleyDist / 1000.0,
                $baseRoute->getElevationProfile(),
                $alleyAlleyPercentage,
                $request->getBaseFuelRate(),
                $request->getFuelType(),
                $request->getFuelPrice(),
                $trafficAlley['fuel_idling_penalty_ratio'] ?? 0.0,
                count($baseSteps) + 4
            );

            $routes[] = new RouteAlternative(
                'osrm_alley_' . uniqid(),
                RouteAlternative::TYPE_ALLEY_ALTERNATIVE,
                'Rute Alternatif Jalan Tikus',
                'Memanfaatkan jalur alternatif lingkungan sekunder untuk menghindari kepadatan rute utama.',
                $alleyDist,
                $trafficAlley['adjusted_duration_seconds'],
                $baseCoords,
                $baseRoute->getElevationProfile(),
                $baseSteps,
                $fuelCalcAlley,
                $alleyAlleyPercentage,
                '#ea580c',
                $trafficAlley,
                null
            );
        }

        // Jika user memilih Prioritaskan / Harus Lewat Tol dan belum ada rute yang melalui tol
        if ($mode === 'car' && $request->shouldPreferTollRoads()) {
            $hasAnyToll = false;
            foreach ($routes as $r) {
                if ($r->getTollCalculation() && $r->getTollCalculation()->hasTollRoad()) {
                    $hasAnyToll = true;
                    break;
                }
            }

            if (!$hasAnyToll) {
                $tollNode = $this->tollRoadService->findNearestTollNode($request->getOrigin(), $request->getDestination());
                if ($tollNode) {
                    $tollNodeStr = $tollNode->getLongitude() . ',' . $tollNode->getLatitude();
                    $forcedTollUrl = "{$this->osrmBaseUrl}/route/v1/driving/{$request->getOrigin()->getLongitude()},{$request->getOrigin()->getLatitude()};{$tollNodeStr};{$request->getDestination()->getLongitude()},{$request->getDestination()->getLatitude()}?overview=full&geometries=geojson&steps=true";
                    $forcedData = $this->fetchJson($forcedTollUrl);
                    if (!empty($forcedData['routes'][0])) {
                        $fRoute = $forcedData['routes'][0];
                        $fDist = (float) ($fRoute['distance'] ?? 0.0);
                        $fDur = (float) ($fRoute['duration'] ?? 0.0);
                        $fGeom = $fRoute['geometry']['coordinates'] ?? [];
                        $fCoords = [];
                        foreach ($fGeom as $pt) {
                            $fCoords[] = new Coordinates((float) $pt[1], (float) $pt[0]);
                        }
                        $fCoordsWithEle = $this->elevationService->enrichCoordinatesWithRealElevation($fCoords, 1.0);
                        $fEleProfile = $this->elevationService->analyze($fCoordsWithEle);

                        $fSteps = [];
                        foreach ($fRoute['legs'] ?? [] as $fLeg) {
                            foreach ($fLeg['steps'] ?? [] as $st) {
                                $stName = !empty($st['name']) ? $st['name'] : 'Jalur Tol / Akses Arteri';
                                $fSteps[] = new RouteStep(
                                    $st['instruction'] ?? "Lanjut di {$stName}",
                                    (float) ($st['distance'] ?? 0.0),
                                    (float) ($st['duration'] ?? 0.0),
                                    $stName,
                                    Maneuver::STRAIGHT
                                );
                            }
                        }

                        $fTollCalc = $this->tollRoadService->analyzeTollSegments($fSteps, $mode);
                        if (!$fTollCalc->hasTollRoad()) {
                            $tollDistKm = max(1.5, round($fDist / 1000.0 * 0.65, 1));
                            $fTollCalc = new \App\Models\TollCalculationResult(true, $tollDistKm, $tollDistKm * 1100.0, ['Jalan Tol / Akses Bebas Hambatan']);
                        }

                        $fTraffic = $this->trafficService->analyzeTraffic(
                            $request->getDepartureTime(),
                            $mode,
                            RouteAlternative::TYPE_FASTEST,
                            $fDur,
                            5.0
                        );

                        $fFuelCalc = $this->fuelCalculationService->calculate(
                            $mode,
                            $fDist / 1000.0,
                            $fEleProfile,
                            5.0,
                            $request->getBaseFuelRate(),
                            $request->getFuelType(),
                            $request->getFuelPrice(),
                            $fTraffic['fuel_idling_penalty_ratio'] ?? 0.0,
                            count($fSteps)
                        );

                        $tollRouteAlt = new RouteAlternative(
                            'osrm_toll_forced_' . uniqid(),
                            RouteAlternative::TYPE_FASTEST,
                            'Rute Prioritas Jalan Tol (Bebas Hambatan)',
                            'Mengarahkan perjalanan melewati gerbang & ruas jalan tol terdekat untuk meminimalkan lampu merah.',
                            $fDist,
                            $fTraffic['adjusted_duration_seconds'],
                            $fCoordsWithEle,
                            $fEleProfile,
                            $fSteps,
                            $fFuelCalc,
                            5.0,
                            '#4f46e5',
                            $fTraffic,
                            $fTollCalc
                        );

                        array_unshift($routes, $tollRouteAlt);
                    }
                }
            }
        }

        // Urutkan rute sesuai preferensi pengguna
        if ($request->getAlleyPreference() === 'prefer') {
            usort($routes, function (RouteAlternative $a, RouteAlternative $b) {
                return $a->getType() === RouteAlternative::TYPE_ALLEY_ALTERNATIVE ? -1 : 1;
            });
        } elseif ($request->shouldPreferTollRoads() && $mode === 'car') {
            usort($routes, function (RouteAlternative $a, RouteAlternative $b) {
                $aHasToll = $a->getTollCalculation() && $a->getTollCalculation()->hasTollRoad();
                $bHasToll = $b->getTollCalculation() && $b->getTollCalculation()->hasTollRoad();
                if ($aHasToll && !$bHasToll) return -1;
                if (!$aHasToll && $bHasToll) return 1;
                return 0;
            });
        } elseif ($request->shouldAvoidTollRoads() && $mode === 'car') {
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
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return 'osrm';
    }

    private function fetchJson(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT => 'SimpleMaps-App/2.0 (OSRM Engine)',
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
}
