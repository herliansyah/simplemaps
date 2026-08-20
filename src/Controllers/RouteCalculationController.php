<?php

namespace App\Controllers;

use App\DTO\RouteCalculationRequest;
use App\Models\Coordinates;
use App\Services\ElevationService;
use App\Services\FuelCalculationService;
use App\Services\RoutingService;
use App\Services\RoutingSimulator;
use App\Services\TrafficService;
use App\Services\WaypointOptimizerService;
use App\Utils\Response;

/**
 * Class RouteCalculationController
 * 
 * Controller utama untuk menerima request kalkulasi rute cerdas, multi-waypoint, dan estimasi efisiensi bahan bakar.
 */
class RouteCalculationController
{
    private RoutingService $routingService;

    public function __construct(?RoutingService $routingService = null)
    {
        if ($routingService !== null) {
            $this->routingService = $routingService;
        } else {
            $elevationService = new ElevationService();
            $fuelService = new FuelCalculationService();
            $trafficService = new TrafficService();
            $optimizerService = new WaypointOptimizerService();
            $simulator = new RoutingSimulator($elevationService, $fuelService, $trafficService);
            $this->routingService = new RoutingService(
                $simulator,
                $elevationService,
                $fuelService,
                $trafficService,
                $optimizerService
            );
        }
    }

    /**
     * Endpoint POST /api/routes/calculate
     */
    public function calculate(): void
    {
        $rawInput = file_get_contents('php://input');
        $body = json_decode($rawInput, true);

        if (!is_array($body)) {
            $body = $_POST;
        }

        try {
            $requestDto = RouteCalculationRequest::fromArray($body);
        } catch (\Throwable $e) {
            Response::error($e->getMessage(), 422);
            return;
        }

        // Eksekusi kalkulasi rute via DTO
        $result = $this->routingService->calculateRoutes($requestDto);

        $routesOutput = [];
        foreach ($result['routes'] as $route) {
            $routesOutput[] = $route->toArray();
        }

        // Susun perbandingan cepat
        $comparison = $this->generateComparisonSummary($routesOutput, $requestDto->getMode());

        Response::json([
            'mode' => $requestDto->getMode(),
            'departure_time' => $requestDto->getDepartureTime(),
            'alley_preference' => $requestDto->getAlleyPreference(),
            'avoid_steep_slopes' => $requestDto->shouldAvoidSteepSlopes(),
            'origin' => $requestDto->getOrigin()->toArray(),
            'destination' => $requestDto->getDestination()->toArray(),
            'waypoints_count' => count($requestDto->getWaypoints()),
            'routes_count' => count($routesOutput),
            'optimization_info' => $result['optimization_info'],
            'routes' => $routesOutput,
            'comparison' => $comparison
        ], 'Kalkulasi rute berhasil diselesaikan');
    }

    /**
     * Menghasilkan ringkasan perbandingan metrik antara rute tercepat dan terhemat.
     */
    private function generateComparisonSummary(array $routes, string $mode): array
    {
        if (count($routes) < 2) {
            return [];
        }

        $fastest = $routes[0] ?? null;
        $eco = $routes[1] ?? null;

        if (!$fastest || !$eco) {
            return [];
        }

        $timeDiffSeconds = ($eco['duration_seconds'] ?? 0) - ($fastest['duration_seconds'] ?? 0);
        $costDiffIdr = 0;
        $litersSaved = 0.0;

        if ($mode !== 'foot') {
            $fastestCost = $fastest['fuel_calculation']['total_cost_idr'] ?? 0;
            $ecoCost = $eco['fuel_calculation']['total_cost_idr'] ?? 0;
            $costDiffIdr = $fastestCost - $ecoCost;

            $fastestLiters = $fastest['fuel_calculation']['total_liters'] ?? 0;
            $ecoLiters = $eco['fuel_calculation']['total_liters'] ?? 0;
            $litersSaved = max(0, $fastestLiters - $ecoLiters);
        }

        return [
            'recommended_route_id' => ($costDiffIdr > 2000) ? ($eco['id'] ?? '') : ($fastest['id'] ?? ''),
            'fuel_savings_liters' => round($litersSaved, 3),
            'fuel_savings_idr' => round(max(0, $costDiffIdr)),
            'fuel_savings_formatted' => 'Rp ' . number_format(max(0, $costDiffIdr), 0, ',', '.'),
            'extra_time_minutes' => round(max(0, $timeDiffSeconds / 60), 1)
        ];
    }
}
