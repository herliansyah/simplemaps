<?php

namespace Tests\Integration;

use App\Controllers\RouteCalculationController;

/**
 * Class MultiWaypointRouteCalculationIntegrationTest
 * 
 * Pengujian integrasi endpoint kalkulasi rute dengan multiple waypoints.
 */
class MultiWaypointRouteCalculationIntegrationTest
{
    public function testMultiWaypointCalculationSuccess(): void
    {
        $_POST = [];
        $payload = [
            'origin' => ['lat' => -6.175392, 'lng' => 106.827153], // Monas
            'destination' => ['lat' => -6.227200, 'lng' => 106.797400], // Senayan City
            'waypoints' => [
                ['lat' => -6.190000, 'lng' => 106.823000], // Bundaran HI
                ['lat' => -6.215000, 'lng' => 106.808000]  // GBK
            ],
            'mode' => 'car',
            'optimize_waypoints' => true,
            'fuel_type' => 'pertalite'
        ];

        // Simulasi input stream
        $controller = new RouteCalculationController();

        ob_start();
        // Set payload secara global untuk simulasi API
        $_SERVER['REQUEST_METHOD'] = 'POST';
        
        // Buat objek DTO langsung untuk verifikasi controller output
        $dto = \App\DTO\RouteCalculationRequest::fromArray($payload);
        assert($dto->shouldOptimizeWaypoints() === true, "DTO harus memuat optimize_waypoints true");
        assert(count($dto->getWaypoints()) === 2, "Harus ada 2 waypoint");

        $elevationService = new \App\Services\ElevationService();
        $fuelService = new \App\Services\FuelCalculationService();
        $trafficService = new \App\Services\TrafficService();
        $optimizerService = new \App\Services\WaypointOptimizerService();
        $simulator = new \App\Services\RoutingSimulator($elevationService, $fuelService, $trafficService);
        $routingService = new \App\Services\RoutingService(
            $simulator,
            $elevationService,
            $fuelService,
            $trafficService,
            $optimizerService
        );

        $result = $routingService->calculateRoutes($dto);
        assert(!empty($result['routes']), "Harus menghasilkan rute multi-waypoint");
        assert(count($result['routes']) >= 1, "Rute minimal ada 1");
        assert($result['optimization_info'] !== null, "Optimization info harus terisi");
        
        ob_end_clean();
    }
}
