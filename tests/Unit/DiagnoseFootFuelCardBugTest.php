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

$hasFuelMention = false;
foreach ($routes as $idx => $r) {
    $arr = $r->toArray();
    echo "Rute #{$idx}: {$arr['title']} ({$arr['type']})\n";
    echo "  Deskripsi: {$arr['description']}\n";
    if (stripos($arr['title'], 'BBM') !== false || stripos($arr['description'], 'bensin') !== false || stripos($arr['title'], 'Hemat BBM') !== false) {
        $hasFuelMention = true;
    }
}

// Cek apakah ada perbandingan BBM di mode jalan kaki
if (!empty($result['comparison']['fuel_savings_idr']) && $result['comparison']['fuel_savings_idr'] > 0) {
    $hasFuelMention = true;
    echo "  Comparison Fuel Savings: {$result['comparison']['fuel_savings_idr']}\n";
}

if ($hasFuelMention) {
    echo "[FAIL/RED] Bug Terdeteksi: Mode jalan kaki masih memunculkan teks/kartu Hemat BBM atau bensin!\n";
    exit(1);
} else {
    echo "[PASS/GREEN] Sukses: Mode jalan kaki tidak menyebut BBM/bensin sama sekali.\n";
    exit(0);
}
