<?php

namespace App\Services;

use App\Models\Coordinates;
use App\Utils\GeoMath;

/**
 * Class WaypointOptimizerService
 * 
 * Layanan untuk mengoptimalkan urutan titik singgah perantara (Traveling Salesperson Problem Heuristic) guna meminimalkan jarak tempuh dan konsumsi BBM.
 */
class WaypointOptimizerService
{
    /**
     * Mengoptimalkan urutan kunjungan titik perantara.
     *
     * @param Coordinates $origin Titik keberangkatan
     * @param Coordinates $destination Titik tujuan akhir
     * @param array<Coordinates> $waypoints Daftar titik singgah
     * @return array{waypoints: array<Coordinates>, original_distance: float, optimized_distance: float, distance_saved_meters: float, distance_saved_percent: float}
     */
    public function optimize(Coordinates $origin, Coordinates $destination, array $waypoints): array
    {
        $count = count($waypoints);
        if ($count <= 1) {
            $totalDist = $this->calculateTotalDistance($origin, $destination, $waypoints);
            return [
                'waypoints' => $waypoints,
                'original_distance' => $totalDist,
                'optimized_distance' => $totalDist,
                'distance_saved_meters' => 0.0,
                'distance_saved_percent' => 0.0
            ];
        }

        $originalDistance = $this->calculateTotalDistance($origin, $destination, $waypoints);

        // Cari permutasi terbaik dengan algoritma Nearest Neighbor & Brute Force Permutasi (karena N <= 5 sangat cepat)
        $bestPermutation = $waypoints;
        $bestDistance = $originalDistance;

        $permutations = $this->generatePermutations($waypoints);

        foreach ($permutations as $perm) {
            $dist = $this->calculateTotalDistance($origin, $destination, $perm);
            if ($dist < $bestDistance) {
                $bestDistance = $dist;
                $bestPermutation = $perm;
            }
        }

        $distanceSaved = max(0.0, $originalDistance - $bestDistance);
        $percentSaved = $originalDistance > 0 ? ($distanceSaved / $originalDistance) * 100.0 : 0.0;

        return [
            'waypoints' => $bestPermutation,
            'original_distance' => round($originalDistance, 1),
            'optimized_distance' => round($bestDistance, 1),
            'distance_saved_meters' => round($distanceSaved, 1),
            'distance_saved_percent' => round($percentSaved, 1)
        ];
    }

    /**
     * Menghitung total jarak garis geodesik dari Origin -> Waypoints -> Destination.
     *
     * @param Coordinates $origin
     * @param Coordinates $destination
     * @param array<Coordinates> $waypoints
     * @return float
     */
    public function calculateTotalDistance(Coordinates $origin, Coordinates $destination, array $waypoints): float
    {
        $chain = array_merge([$origin], $waypoints, [$destination]);
        $total = 0.0;

        for ($i = 0; $i < count($chain) - 1; $i++) {
            $total += GeoMath::haversineDistance($chain[$i], $chain[$i + 1]);
        }

        return $total;
    }

    /**
     * Menghasilkan seluruh kemungkinan permutasi array elemen (N <= 6).
     *
     * @param array $items
     * @return array<array>
     */
    private function generatePermutations(array $items): array
    {
        if (count($items) <= 1) {
            return [$items];
        }

        $result = [];
        for ($i = 0; $i < count($items); $i++) {
            $current = $items[$i];
            $remaining = array_values(array_diff_key($items, [$i => $current]));
            foreach ($this->generatePermutations($remaining) as $subPerm) {
                $result[] = array_merge([$current], $subPerm);
            }
        }

        return $result;
    }
}
