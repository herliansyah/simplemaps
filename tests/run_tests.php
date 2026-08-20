<?php

/**
 * Test Suite Runner Mandiri SimpleMaps
 */

require_once __DIR__ . '/bootstrap.php';

// Pastikan lingkungan adalah testing
if (getenv('APP_ENV') !== 'testing') {
    echo "\033[31m[ERROR] Environment bukan 'testing'! Pengujian dibatalkan.\033[0m\n";
    exit(1);
}

echo "\n=======================================================\n";
echo "       SimpleMaps Automated Test Suite Runner\n";
echo "=======================================================\n\n";

$testClasses = [
    \Tests\Unit\CoordinatesTest::class,
    \Tests\Unit\ElevationServiceTest::class,
    \Tests\Unit\FuelCalculationServiceTest::class,
    \Tests\Unit\TrafficServiceTest::class,
    \Tests\Unit\RoutingSimulatorTest::class,
    \Tests\Integration\RouteCalculationIntegrationTest::class,
];

$passedCount = 0;
$failedCount = 0;

foreach ($testClasses as $class) {
    echo "Menjalankan Test: " . $class . "\n";
    $instance = new $class();
    $methods = get_class_methods($instance);

    foreach ($methods as $method) {
        if (strpos($method, 'test') === 0) {
            try {
                $instance->$method();
                echo "  \033[32m✔ {$method}\033[0m\n";
                $passedCount++;
            } catch (\Throwable $e) {
                echo "  \033[31m✖ {$method}: " . $e->getMessage() . "\033[0m\n";
                $failedCount++;
            }
        }
    }
    echo "\n";
}

echo "-------------------------------------------------------\n";
if ($failedCount === 0) {
    echo "\033[32mSEMUA TEST BERHASIL DILALUI! ({$passedCount} passed, 0 failed)\033[0m\n";
    echo "=======================================================\n\n";
    exit(0);
} else {
    echo "\033[31mTERDAPAT TEST GAGAL! ({$passedCount} passed, {$failedCount} failed)\033[0m\n";
    echo "=======================================================\n\n";
    exit(1);
}
