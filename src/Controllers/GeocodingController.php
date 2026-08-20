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
}
