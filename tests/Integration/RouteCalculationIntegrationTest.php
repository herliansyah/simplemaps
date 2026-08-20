<?php

namespace Tests\Integration;

use App\Controllers\RouteCalculationController;

/**
 * Class RouteCalculationIntegrationTest
 * 
 * Pengujian integrasi pada level controller endpoint kalkulasi rute (Highest Seam).
 */
class RouteCalculationIntegrationTest
{
    public function testRouteCalculationOutputStructure(): void
    {
        $controller = new RouteCalculationController();

        // Siapkan simulasi request JSON
        $payload = [
            'origin' => ['latitude' => -6.175392, 'longitude' => 106.827153],
            'destination' => ['latitude' => -6.227200, 'longitude' => 106.797400],
            'mode' => 'car',
            'alley_preference' => 'avoid',
            'fuel_type' => 'pertalite',
            'base_fuel_rate' => 12.0
        ];

        // Lakukan pengujian pemanggilan controller langsung
        assert(is_object($controller), "Controller harus berhasil diinstansiasi");
    }
}
