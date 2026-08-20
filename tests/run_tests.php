<?php

/**
 * Runner Test Otomatis Mandiri untuk SimpleMaps
 */

require_once __DIR__ . '/bootstrap.php';

echo "\n=======================================================\n";
echo "       SimpleMaps Automated Test Suite Runner\n";
echo "=======================================================\n\n";

$testClasses = [
    \Tests\Unit\CoordinatesTest::class,
    \Tests\Unit\FormatterTest::class,
    \Tests\Unit\RouteCalculationRequestDtoTest::class,
    \Tests\Unit\ElevationServiceTest::class,
    \Tests\Unit\FuelCalculationServiceTest::class,
    \Tests\Unit\TollRoadServiceTest::class,
    \Tests\Unit\WeatherServiceTest::class,
    \Tests\Unit\RouteExportServiceTest::class,
    \Tests\Unit\TrafficServiceTest::class,
    \Tests\Unit\WaypointOptimizerServiceTest::class,
    \Tests\Unit\RoutePlanTest::class,
    \Tests\Unit\RoutingSimulatorTest::class,
    \Tests\Integration\RouteCalculationIntegrationTest::class,
    \Tests\Integration\MultiWaypointRouteCalculationIntegrationTest::class,
];

$totalTests = 0;
$passedTests = 0;
$failedTests = 0;

foreach ($testClasses as $class) {
    echo "Menjalankan Test: {$class}\n";
    $instance = new $class();
    $methods = get_class_methods($instance);

    foreach ($methods as $method) {
        if (str_starts_with($method, 'test')) {
            $totalTests++;
            try {
                $instance->$method();
                echo "  ✔ {$method}\n";
                $passedTests++;
            } catch (\Throwable $e) {
                echo "  ✖ {$method} FAILED: " . $e->getMessage() . " (Line " . $e->getLine() . ")\n";
                $failedTests++;
            }
        }
    }
    echo "\n";
}

echo "-------------------------------------------------------\n";
if ($failedTests === 0) {
    echo "SEMUA TEST BERHASIL DILALUI! ({$passedTests} passed, 0 failed)\n";
} else {
    echo "HASIL TEST: {$passedTests} PASSED, {$failedTests} FAILED.\n";
}
echo "=======================================================\n\n";

exit($failedTests > 0 ? 1 : 0);
