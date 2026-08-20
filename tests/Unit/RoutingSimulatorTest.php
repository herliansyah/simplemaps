<?php

namespace Tests\Unit;

use App\Models\Coordinates;
use App\Models\RouteAlternative;
use App\Services\ElevationService;
use App\Services\FuelCalculationService;
use App\Services\RoutingSimulator;

/**
 * Class RoutingSimulatorTest
 * 
 * Pengujian unit untuk mesin simulasi rute mandiri.
 */
class RoutingSimulatorTest
{
    public function testGenerateAlternativesGeneratesThreeRoutes(): void
    {
        $elevationService = new ElevationService();
        $fuelService = new FuelCalculationService();
        $simulator = new RoutingSimulator($elevationService, $fuelService);

        $origin = new Coordinates(-6.175392, 106.827153);
        $destination = new Coordinates(-6.227200, 106.797400);

        $routes = $simulator->generateAlternatives($origin, $destination);

        assert(count($routes) === 3, "Harus menghasilkan 3 alternatif rute");

        $types = array_map(fn(RouteAlternative $r) => $r->getType(), $routes);
        assert(in_array(RouteAlternative::TYPE_FASTEST, $types), "Harus memuat FastestRoute");
        assert(in_array(RouteAlternative::TYPE_FUEL_EFFICIENT, $types), "Harus memuat FuelEfficientRoute");
        assert(in_array(RouteAlternative::TYPE_ALLEY_ALTERNATIVE, $types), "Harus memuat AlleyAlternativeRoute");

        // Periksa data geometri koordinat
        assert(count($routes[0]->getCoordinates()) > 0, "Rute harus memiliki titik-titik koordinat");
        assert(count($routes[0]->getSteps()) > 0, "Rute harus memiliki langkah-langkah navigasi");
    }
}
