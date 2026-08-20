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
    private string $osrmBaseUrl;
    private string $osmFootBaseUrl;

    public function __construct(
        ElevationService $elevationService,
        FuelCalculationService $fuelCalculationService,
        ?TrafficService $trafficService = null,
        string $osrmBaseUrl = 'https://router.project-osrm.org',
        string $osmFootBaseUrl = 'https://routing.openstreetmap.de/routed-foot'
    ) {
        $this->elevationService = $elevationService;
        $this->fuelCalculationService = $fuelCalculationService;
        $this->trafficService = $trafficService ?? new TrafficService();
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
        }

        // Urutkan rute sesuai preferensi pengguna
        if ($request->getAlleyPreference() === 'prefer') {
            usort($routes, function (RouteAlternative $a, RouteAlternative $b) {
                return $a->getType() === RouteAlternative::TYPE_ALLEY_ALTERNATIVE ? -1 : 1;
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
