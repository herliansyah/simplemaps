<?php

namespace App\Services;

use App\Contracts\RoutingProviderInterface;
use App\DTO\RouteCalculationRequest;
use App\Models\Coordinates;
use App\Models\RouteAlternative;
use App\Models\RoutePlan;
use App\Providers\OpenRouteServiceRoutingProvider;
use App\Providers\OsrmRoutingProvider;
use App\Providers\SimulatorRoutingProvider;
use App\Utils\Env;

/**
 * Class RoutingService
 * 
 * Deep Module Orchestrator yang mengelola perutean cerdas multi-moda, optimasi rute TSP,
 * serta mengeksekusi Fallback Provider Chain (OpenRouteService -> OSRM/OSM Foot -> Local Simulator).
 */
class RoutingService
{
    /** @var array<RoutingProviderInterface> */
    private array $providers;
    private WaypointOptimizerService $waypointOptimizer;
    private WeatherService $weatherService;

    /**
     * @param RoutingSimulator|null $simulator
     * @param ElevationService|null $elevationService
     * @param FuelCalculationService|null $fuelCalculationService
     * @param TrafficService|null $trafficService
     * @param WaypointOptimizerService|null $waypointOptimizer
     * @param WeatherService|null $weatherService
     * @param string|null $apiKey
     * @param array<RoutingProviderInterface>|null $customProviders
     */
    public function __construct(
        ?RoutingSimulator $simulator = null,
        ?ElevationService $elevationService = null,
        ?FuelCalculationService $fuelCalculationService = null,
        ?TrafficService $trafficService = null,
        ?WaypointOptimizerService $waypointOptimizer = null,
        ?WeatherService $weatherService = null,
        ?string $apiKey = null,
        ?array $customProviders = null
    ) {
        $this->waypointOptimizer = $waypointOptimizer ?? new WaypointOptimizerService();
        $this->weatherService = $weatherService ?? new WeatherService();

        if ($customProviders !== null) {
            $this->providers = $customProviders;
        } else {
            $eleService = $elevationService ?? new ElevationService();
            $fuelService = $fuelCalculationService ?? new FuelCalculationService();
            $trafService = $trafficService ?? new TrafficService();
            $sim = $simulator ?? new RoutingSimulator($eleService, $fuelService, $trafService);
            $key = $apiKey ?? Env::get('OPENROUTESERVICE_API_KEY', '');

            $this->providers = [
                new OpenRouteServiceRoutingProvider($eleService, $fuelService, $trafService, $key),
                new OsrmRoutingProvider($eleService, $fuelService, $trafService),
                new SimulatorRoutingProvider($sim)
            ];
        }
    }

    /**
     * Menghitung rute perjalanan dan mengembalikan Domain Aggregate RoutePlan.
     *
     * @param RouteCalculationRequest $request
     * @return RoutePlan
     */
    public function calculatePlan(RouteCalculationRequest $request): RoutePlan
    {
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

        // Eksekusi Fallback Provider Chain
        foreach ($this->providers as $provider) {
            if ($provider->isAvailable()) {
                try {
                    $routes = $provider->calculate($request);
                    if (!empty($routes)) {
                        break;
                    }
                } catch (\Throwable $e) {
                    // Lanjut ke provider berikutnya di dalam rantai
                    continue;
                }
            }
        }

        // Domain Enrichment: Weather Intelligence
        if (!empty($routes)) {
            $weatherInfo = $this->weatherService->analyzeRouteWeather(
                $routes[0]->getCoordinates(),
                $request->getMode()
            );

            $enrichedRoutes = [];
            foreach ($routes as $route) {
                if ($route->getWeatherInfo() === null) {
                    $enrichedRoutes[] = new RouteAlternative(
                        $route->getId(),
                        $route->getType(),
                        $route->getTitle(),
                        $route->getDescription(),
                        $route->getDistanceMeters(),
                        $route->getDurationSeconds(),
                        $route->getCoordinates(),
                        $route->getElevationProfile(),
                        $route->getSteps(),
                        $route->getFuelCalculation(),
                        $route->getAlleyPercentage(),
                        $route->getColor(),
                        $route->getTrafficInfo(),
                        $route->getTollCalculation(),
                        $weatherInfo
                    );
                } else {
                    $enrichedRoutes[] = $route;
                }
            }
            $routes = $enrichedRoutes;
        }

        return new RoutePlan($routes, $optimizationInfo, $request->getMode());
    }

    /**
     * Menghitung dan menyajikan alternatif rute cerdas (Kompatibilitas Array legacy & DTO).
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
     * @return array{routes: array<RouteAlternative>, optimization_info: array|null, plan: RoutePlan}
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

        $plan = $this->calculatePlan($request);

        return [
            'routes' => $plan->getRoutes(),
            'optimization_info' => $plan->getOptimizationInfo(),
            'plan' => $plan
        ];
    }
}
