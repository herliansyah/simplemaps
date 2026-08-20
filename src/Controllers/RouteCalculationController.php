<?php

namespace App\Controllers;

use App\Models\Coordinates;
use App\Services\ElevationService;
use App\Services\FuelCalculationService;
use App\Services\RoutingService;
use App\Services\RoutingSimulator;
use App\Utils\Response;

/**
 * Class RouteCalculationController
 * 
 * Controller utama untuk menerima request kalkulasi rute cerdas dan estimasi efisiensi bahan bakar.
 */
class RouteCalculationController
{
    private RoutingService $routingService;

    public function __construct(?RoutingService $routingService = null)
    {
        if ($routingService !== null) {
            $this->routingService = $routingService;
        } else {
            $elevationService = new ElevationService();
            $fuelService = new FuelCalculationService();
            $simulator = new RoutingSimulator($elevationService, $fuelService);
            $this->routingService = new RoutingService($simulator, $elevationService, $fuelService);
        }
    }

    /**
     * Endpoint POST /api/routes/calculate
     */
    public function calculate(): void
    {
        $rawInput = file_get_contents('php://input');
        $body = json_decode($rawInput, true);

        if (!is_array($body)) {
            // Coba ambil dari $_POST jika format form-urlencoded
            $body = $_POST;
        }

        // Validasi keberadaan titik Origin dan Destination
        if (empty($body['origin']) || empty($body['destination'])) {
            Response::error('Titik awal (origin) dan titik tujuan (destination) wajib diisi.', 422);
            return;
        }

        try {
            $origin = Coordinates::fromArray($body['origin']);
            $destination = Coordinates::fromArray($body['destination']);
        } catch (\Throwable $e) {
            Response::error('Format koordinat origin atau destination tidak valid: ' . $e->getMessage(), 422);
            return;
        }

        // Parsing daftar Waypoints jika ada
        $waypoints = [];
        if (!empty($body['waypoints']) && is_array($body['waypoints'])) {
            foreach ($body['waypoints'] as $wp) {
                try {
                    $waypoints[] = Coordinates::fromArray($wp);
                } catch (\Throwable $e) {
                    // Abaikan waypoint tidak valid
                }
            }
        }

        // Parameter preferensi navigasi
        $mode = strtolower($body['mode'] ?? 'car');
        if (!in_array($mode, ['car', 'motorcycle', 'foot'])) {
            $mode = 'car';
        }

        $alleyPreference = strtolower($body['alley_preference'] ?? 'avoid');
        if (!in_array($alleyPreference, ['avoid', 'allow', 'prefer'])) {
            $alleyPreference = 'avoid';
        }

        $avoidSteepSlopes = filter_var($body['avoid_steep_slopes'] ?? false, FILTER_VALIDATE_BOOLEAN);

        // Parameter waktu keberangkatan (jam sibuk / lalu lintas)
        $departureTime = strtolower($body['departure_time'] ?? 'now');

        // Parameter bahan bakar
        $fuelType = strtolower($body['fuel_type'] ?? 'pertalite');
        $fuelPrice = isset($body['fuel_price']) ? (float) $body['fuel_price'] : null;
        $fuelRate = isset($body['base_fuel_rate']) ? (float) $body['base_fuel_rate'] : null;

        // Eksekusi kalkulasi rute
        $routeAlternatives = $this->routingService->calculateRoutes(
            $origin,
            $destination,
            $waypoints,
            $mode,
            $alleyPreference,
            $avoidSteepSlopes,
            $fuelRate,
            $fuelType,
            $fuelPrice,
            $departureTime
        );

        $routesOutput = [];
        foreach ($routeAlternatives as $route) {
            $routesOutput[] = $route->toArray();
        }

        // Susun perbandingan cepat (Comparison Summary)
        $comparison = $this->generateComparisonSummary($routesOutput, $mode);

        Response::json([
            'mode' => $mode,
            'departure_time' => $departureTime,
            'alley_preference' => $alleyPreference,
            'avoid_steep_slopes' => $avoidSteepSlopes,
            'origin' => $origin->toArray(),
            'destination' => $destination->toArray(),
            'waypoints_count' => count($waypoints),
            'routes_count' => count($routesOutput),
            'routes' => $routesOutput,
            'comparison' => $comparison
        ], 'Kalkulasi rute berhasil diselesaikan');
    }

    /**
     * Menghasilkan ringkasan perbandingan metrik antara rute tercepat dan terhemat.
     */
    private function generateComparisonSummary(array $routes, string $mode): array
    {
        if (count($routes) < 2) {
            return [];
        }

        $fastest = $routes[0] ?? null;
        $eco = $routes[1] ?? null;

        if (!$fastest || !$eco) {
            return [];
        }

        $timeDiffSeconds = ($eco['duration_seconds'] ?? 0) - ($fastest['duration_seconds'] ?? 0);
        $costDiffIdr = 0;
        $litersSaved = 0.0;

        if ($mode !== 'foot') {
            $fastestCost = $fastest['fuel_calculation']['total_cost_idr'] ?? 0;
            $ecoCost = $eco['fuel_calculation']['total_cost_idr'] ?? 0;
            $costDiffIdr = $fastestCost - $ecoCost;

            $fastestLiters = $fastest['fuel_calculation']['total_liters'] ?? 0;
            $ecoLiters = $eco['fuel_calculation']['total_liters'] ?? 0;
            $litersSaved = max(0, $fastestLiters - $ecoLiters);
        }

        return [
            'recommended_route_id' => ($costDiffIdr > 2000) ? ($eco['id'] ?? '') : ($fastest['id'] ?? ''),
            'fuel_savings_liters' => round($litersSaved, 3),
            'fuel_savings_idr' => round(max(0, $costDiffIdr)),
            'fuel_savings_formatted' => 'Rp ' . number_format(max(0, $costDiffIdr), 0, ',', '.'),
            'extra_time_minutes' => round(max(0, $timeDiffSeconds / 60), 1)
        ];
    }
}
