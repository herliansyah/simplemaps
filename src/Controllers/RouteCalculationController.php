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

        // Eksekusi kalkulasi rute via DTO dan terima Domain Aggregate RoutePlan
        $plan = $this->routingService->calculatePlan($requestDto);
        $planData = $plan->toArray();

        Response::json(array_merge([
            'mode' => $requestDto->getMode(),
            'departure_time' => $requestDto->getDepartureTime(),
            'alley_preference' => $requestDto->getAlleyPreference(),
            'avoid_steep_slopes' => $requestDto->shouldAvoidSteepSlopes(),
            'origin' => $requestDto->getOrigin()->toArray(),
            'destination' => $requestDto->getDestination()->toArray(),
            'waypoints_count' => count($requestDto->getWaypoints()),
        ], $planData), 'Kalkulasi rute berhasil diselesaikan');
    }
}
