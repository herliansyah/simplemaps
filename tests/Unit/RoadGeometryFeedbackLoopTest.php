<?php

/**
 * Feedback Loop: Verifikasi apakah rute mengikuti jalan raya nyata OpenStreetMap
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Models\Coordinates;
use App\Services\ElevationService;
use App\Services\FuelCalculationService;
use App\Services\RoutingService;
use App\Services\RoutingSimulator;

$elevationService = new ElevationService();
$fuelService = new FuelCalculationService();
$simulator = new RoutingSimulator($elevationService, $fuelService);
$routingService = new RoutingService($simulator, $elevationService, $fuelService);

// Titik Monas ke Senayan City (Rute nyata di Jakarta)
$origin = new Coordinates(-6.175392, 106.827153);
$destination = new Coordinates(-6.227200, 106.797400);

$routes = $routingService->calculateRoutes($origin, $destination);

echo "Jumlah Rute: " . count($routes) . "\n";
foreach ($routes as $route) {
    echo "Rute: " . $route->getTitle() . " | ID: " . $route->getId() . "\n";
    $coords = $route->getCoordinates();
    echo "Jumlah titik koordinat lintasan: " . count($coords) . "\n";
    
    // Periksa apakah rute ini adalah simulasi kurva sintetis atau jalan raya nyata
    if (strpos($route->getId(), 'sim_') === 0 || strpos($route->getId(), 'route_') === 0) {
        echo "STATUS: [RED] Rute masih menggunakan kurva sintetis garis lurus interpolasi (bukan geometri jalan raya nyata OSM)\n";
    } else {
        echo "STATUS: [GREEN] Rute mengikuti jalan raya nyata OSM\n";
    }
}
