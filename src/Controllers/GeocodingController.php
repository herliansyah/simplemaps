<?php

namespace App\Controllers;

use App\Services\GeocodingService;
use App\Utils\Response;

/**
 * Class GeocodingController
 * 
 * Controller untuk menangani pencarian geocoding alamat dan tempat.
 */
class GeocodingController
{
    private GeocodingService $geocodingService;

    public function __construct(?GeocodingService $geocodingService = null)
    {
        $this->geocodingService = $geocodingService ?? new GeocodingService();
    }

    /**
     * Endpoint GET /api/geocoding/search?q=...
     */
    public function search(): void
    {
        $query = $_GET['q'] ?? '';
        if (empty(trim($query))) {
            Response::json([], 'Query pencarian kosong', 200);
            return;
        }

        $results = $this->geocodingService->search($query);
        Response::json($results, 'Hasil pencarian lokasi');
    }

    /**
     * Endpoint GET /api/geocoding/reverse?lat=...&lng=...
     */
    public function reverse(): void
    {
        $lat = isset($_GET['lat']) ? (float) $_GET['lat'] : null;
        $lng = isset($_GET['lng']) ? (float) $_GET['lng'] : (isset($_GET['lon']) ? (float) $_GET['lon'] : null);

        if ($lat === null || $lng === null) {
            Response::json(null, 'Parameter latitude dan longitude wajib diisi', 400);
            return;
        }

        $result = $this->geocodingService->reverse($lat, $lng);
        Response::json($result, 'Hasil reverse geocoding lokasi');
    }
}
