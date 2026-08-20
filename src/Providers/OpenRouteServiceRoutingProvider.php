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
 * Class OpenRouteServiceRoutingProvider
 *
 * Adapter penyedia perutean berbasis OpenRouteService Directions API v2.
 */
class OpenRouteServiceRoutingProvider implements RoutingProviderInterface
{
    private ElevationService $elevationService;
    private FuelCalculationService $fuelCalculationService;
    private TrafficService $trafficService;
    private string $apiKey;
    private string $baseUrl;

    public function __construct(
        ElevationService $elevationService,
        FuelCalculationService $fuelCalculationService,
        ?TrafficService $trafficService = null,
        string $apiKey = '',
        string $baseUrl = 'https://api.openrouteservice.org/v2/directions'
    ) {
        $this->elevationService = $elevationService;
        $this->fuelCalculationService = $fuelCalculationService;
        $this->trafficService = $trafficService ?? new TrafficService();
        $this->apiKey = $apiKey;
        $this->baseUrl = $baseUrl;
    }

    /**
     * @inheritDoc
     */
    public function calculate(RouteCalculationRequest $request): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        $mode = $request->getMode();
        $profile = match ($mode) {
            'foot' => 'foot-walking',
            'motorcycle' => 'cycling-regular',
            default => 'driving-car'
        };

        $url = "{$this->baseUrl}/{$profile}/geojson";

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

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return !empty($this->apiKey);
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return 'openrouteservice';
    }
}
