<?php

namespace Tests\Unit;

use App\Models\Coordinates;
use App\Services\WaypointOptimizerService;

/**
 * Class WaypointOptimizerServiceTest
 * 
 * Pengujian unit algoritma optimasi rute banyak titik singgah (TSP Heuristic).
 */
class WaypointOptimizerServiceTest
{
    public function testWaypointOptimizationSavings(): void
    {
        $service = new WaypointOptimizerService();

        // Rute: Monas (Utara) -> Senayan (Selatan)
        $origin = new Coordinates(-6.175392, 106.827153); // Monas
        $destination = new Coordinates(-6.227200, 106.797400); // Senayan

        // Waypoint disusun sengaja bolak-balik (zigzag)
        $wpFarSouth = new Coordinates(-6.215000, 106.805000); // Semanggi (Lebih dekat ke tujuan)
        $wpNearNorth = new Coordinates(-6.185000, 106.820000); // Sarinah (Dekat titik awal)

        $unoptimizedWaypoints = [$wpFarSouth, $wpNearNorth]; // Urutan zigzag

        $result = $service->optimize($origin, $destination, $unoptimizedWaypoints);

        assert($result['optimized_distance'] <= $result['original_distance'], "Jarak teroptimasi harus lebih kecil atau sama");
        assert($result['waypoints'][0]->getLatitude() === $wpNearNorth->getLatitude(), "Titik Sarinah (Utara) harus dikunjungi terlebih dahulu sebelum Semanggi");
    }
}
