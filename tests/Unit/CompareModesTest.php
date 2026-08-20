<?php

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Models\Coordinates;
use App\Services\ElevationService;
use App\Services\FuelCalculationService;
use App\Services\RoutingService;
use App\Services\RoutingSimulator;
use App\Services\TrafficService;

$elevationService = new ElevationService();
$fuelService = new FuelCalculationService();
$trafficService = new TrafficService();
$simulator = new RoutingSimulator($elevationService, $fuelService, $trafficService);
$routingService = new RoutingService($simulator, $elevationService, $fuelService, $trafficService);

// Monas ke Senayan City (~9.8 km)
$origin = new Coordinates(-6.175392, 106.827153);
$destination = new Coordinates(-6.227200, 106.797400);

echo "=== PERBANDINGAN DURASI PER MODA (Monas -> Senayan City) ===\n\n";

$modes = ['car' => 'Mobil', 'motorcycle' => 'Motor', 'foot' => 'Jalan Kaki'];

foreach ($modes as $mKey => $mLabel) {
    $routes = $routingService->calculateRoutes($origin, $destination, [], $mKey, 'avoid', false, null, 'pertalite', null, 'morning_rush');
    $r = $routes[0];
    echo "[$mLabel]:\n";
    echo "  Jarak: " . $r->toArray()['distance_formatted'] . "\n";
    echo "  Waktu: " . $r->toArray()['duration_formatted'] . "\n";
    echo "  Status Macet: " . ($r->toArray()['traffic_info']['traffic_level'] ?? 'N/A') . "\n";
    if ($mKey !== 'foot') {
        echo "  Bensin: " . $r->toArray()['fuel_calculation']['total_liters'] . " L (" . $r->toArray()['fuel_calculation']['total_cost_formatted'] . ")\n";
    }
    echo "\n";
}
