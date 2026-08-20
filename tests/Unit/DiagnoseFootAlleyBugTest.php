<?php

require_once dirname(__DIR__) . '/bootstrap.php';

use App\DTO\RouteCalculationRequest;
use App\Models\Coordinates;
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

// Test kasus: Perjalanan jalan kaki dari Monas ke Pasar Baru / Gambir (yang kaya gang kecil)
$origin = new Coordinates(-6.175392, 106.827153);
$destination = new Coordinates(-6.166000, 106.833000);

$request = new RouteCalculationRequest(
    $origin,
    $destination,
    [],
    'foot',
    'prefer', // Minta jalan tikus/gang
    false
);

$result = $routingService->calculateRoutes($request);
$routes = $result['routes'];

echo "Jumlah Rute Dihasilkan: " . count($routes) . "\n";
foreach ($routes as $idx => $r) {
    $arr = $r->toArray();
    echo "Rute #{$idx} ({$arr['type']}):\n";
    echo "  Judul: {$arr['title']}\n";
    echo "  Jarak: {$arr['distance_formatted']}\n";
    echo "  Waktu: {$arr['duration_formatted']}\n";
    echo "  Persentase Gang/Alley: {$arr['alley_percentage']}%\n";
    echo "  Langkah Pertama: " . ($arr['steps'][0]['instruction'] ?? '-') . "\n";
    echo "  Langkah Kedua: " . ($arr['steps'][1]['instruction'] ?? '-') . "\n\n";
}

// Assersi gejala bug: Pejalan kaki dengan opsi jalan tikus 'prefer' harus mendapatkan rute gang kecil sebagai rekomendasi utama dengan persentase alley tinggi
$primaryRoute = $routes[0];
$isAlleyPreferred = ($primaryRoute->getType() === \App\Models\RouteAlternative::TYPE_ALLEY_ALTERNATIVE || $primaryRoute->getAlleyPercentage() >= 50.0);

if (!$isAlleyPreferred) {
    echo "[FAIL/RED] Bug Terdeteksi: Rute utama jalan kaki dengan preferensi alley 'prefer' TIDAK memprioritaskan rute gang kecil (Tipe: " . $primaryRoute->getType() . ", Alley: " . $primaryRoute->getAlleyPercentage() . "%)\n";
    exit(1);
} else {
    echo "[PASS/GREEN] Sukses: Rute pejalan kaki memprioritaskan gang kecil/jalan tikus.\n";
    exit(0);
}
