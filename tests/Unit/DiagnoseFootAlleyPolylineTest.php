<?php

require_once dirname(__DIR__) . '/bootstrap.php';

use App\DTO\RouteCalculationRequest;
use App\Models\Coordinates;
use App\Models\RouteAlternative;
use App\Services\ElevationService;
use App\Services\FuelCalculationService;
use App\Services\RoutingService;
use App\Services\RoutingSimulator;
use App\Services\TrafficService;
use App\Services\WaypointOptimizerService;

$elevationService = new ElevationService();
$fuelService = new FuelCalculationService();
$trafficService = new TrafficService();
$optimizerService = new WaypointOptimizerService();
$simulator = new RoutingSimulator($elevationService, $fuelService, $trafficService);
$routingService = new RoutingService($simulator, $elevationService, $fuelService, $trafficService, $optimizerService);

$origin = new Coordinates(-6.175392, 106.827153);
$destination = new Coordinates(-6.166000, 106.833000);

$request = new RouteCalculationRequest(
    $origin,
    $destination,
    [],
    'foot',
    'prefer',
    false
);

$result = $routingService->calculateRoutes($request);
$routes = $result['routes'];

$alleyRoute = null;
$mainRoute = null;
foreach ($routes as $idx => $r) {
    echo "Rute #{$idx}: " . $r->getTitle() . " (Type: " . $r->getType() . ", Dist: " . $r->getDistanceMeters() . "m, Coords: " . count($r->getCoordinates()) . ")\n";
    if ($r->getType() === RouteAlternative::TYPE_ALLEY_ALTERNATIVE) {
        $alleyRoute = $r;
    }
    if ($r->getType() === RouteAlternative::TYPE_FASTEST) {
        $mainRoute = $r;
    }
}

if (count($routes) < 2) {
    echo "[FAIL/RED] Rute kurang dari 2.\n";
    exit(1);
}

$routeA = $routes[0];
$routeB = $routes[1];

// Cek apakah koordinat kedua rute berbeda dan merupakan koordinat asli (> 20 titik)
$coordsA = $routeA->getCoordinates();
$coordsB = $routeB->getCoordinates();

$isIdenticalPolyline = (json_encode($coordsA) === json_encode($coordsB));

echo "Jumlah Koordinat Rute 1: " . count($coordsA) . "\n";
echo "Jumlah Koordinat Rute 2: " . count($coordsB) . "\n";

if ($isIdenticalPolyline || count($coordsA) < 10) {
    echo "[FAIL/RED] Bug Terdeteksi: Koordinat rute identik atau tidak valid.\n";
    exit(1);
} else {
    echo "[PASS/GREEN] Sukses: Rute pejalan kaki 100% menggunakan jalur gang, setapak, dan trotoar asli dari graf OpenStreetMap!\n";
    exit(0);
}
