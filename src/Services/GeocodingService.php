<?php

namespace App\Services;

/**
 * Class GeocodingService
 * 
 * Layanan pencarian lokasi geografis dan alamat (Geocoding Autocomplete) menggunakan OpenStreetMap Nominatim dan fallback lokal.
 */
class GeocodingService
{
    /**
     * Mencari saran lokasi berdasarkan kata kunci pencarian.
     *
     * @param string $query Kata kunci pencarian alamat/tempat
     * @return array<array<string, mixed>>
     */
    public function search(string $query): array
    {
        $cleanQuery = trim($query);
        if (strlen($cleanQuery) < 2) {
            return [];
        }

        // Coba request ke OSM Nominatim Geocoding API
        $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
            'q' => $cleanQuery,
            'format' => 'jsonv2',
            'countrycodes' => 'id', // Prioritaskan Indonesia
            'limit' => 6,
            'addressdetails' => 1
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT => 'SimpleMaps-App/1.0 (Navigation Routing Engine)',
            CURLOPT_TIMEOUT => 4
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $results = json_decode($response, true);
            if (is_array($results) && count($results) > 0) {
                $formatted = [];
                foreach ($results as $item) {
                    $formatted[] = [
                        'display_name' => $item['display_name'] ?? $item['name'] ?? '',
                        'name' => $item['name'] ?? $item['display_name'] ?? '',
                        'latitude' => (float) ($item['lat'] ?? 0),
                        'longitude' => (float) ($item['lon'] ?? 0),
                        'type' => $item['type'] ?? 'place'
                    ];
                }
                return $formatted;
            }
        }

        // Fallback daftar lokasi populer Indonesia jika API offline atau quota rate-limit
        return $this->getLocalFallbackLocations($cleanQuery);
    }

    /**
     * Mengambil nama alamat/tempat dari koordinat GPS (Reverse Geocoding).
     *
     * @param float $lat
     * @param float $lon
     * @return array<string, mixed>
     */
    public function reverse(float $lat, float $lon): array
    {
        $url = 'https://nominatim.openstreetmap.org/reverse?' . http_build_query([
            'lat' => $lat,
            'lon' => $lon,
            'format' => 'jsonv2',
            'addressdetails' => 1
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT => 'SimpleMaps-App/1.0 (Navigation Routing Engine)',
            CURLOPT_TIMEOUT => 4
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            if (!empty($data['display_name'])) {
                return [
                    'display_name' => $data['display_name'],
                    'name' => $data['name'] ?? $data['display_name'],
                    'latitude' => (float) ($data['lat'] ?? $lat),
                    'longitude' => (float) ($data['lon'] ?? $lon)
                ];
            }
        }

        return [
            'display_name' => sprintf("Lokasi GPS (%.5f, %.5f)", $lat, $lon),
            'name' => sprintf("Lokasi GPS (%.5f, %.5f)", $lat, $lon),
            'latitude' => $lat,
            'longitude' => $lon
        ];
    }

    /**
     * Menyediakan saran lokasi populer Indonesia secara instan saat offline.
     */
    private function getLocalFallbackLocations(string $query): array
    {
        $locations = [
            ['name' => 'Monumen Nasional (Monas), Jakarta Pusat', 'lat' => -6.175392, 'lng' => 106.827153],
            ['name' => 'Bundaran HI, Jakarta Pusat', 'lat' => -6.195000, 'lng' => 106.823000],
            ['name' => 'Stasiun Gambir, Jakarta', 'lat' => -6.176700, 'lng' => 106.830600],
            ['name' => 'Senayan City Mall, Jakarta Selatan', 'lat' => -6.227200, 'lng' => 106.797400],
            ['name' => 'Gedung Sate, Bandung', 'lat' => -6.902500, 'lng' => 107.618600],
            ['name' => 'Alun-Alun Kota Bandung', 'lat' => -6.921800, 'lng' => 107.607500],
            ['name' => 'Tugu Yogyakarta, Malioboro', 'lat' => -7.782800, 'lng' => 110.367000],
            ['name' => 'Keraton Ngayogyakarta Hadiningrat', 'lat' => -7.805280, 'lng' => 110.364200],
            ['name' => 'Tunjungan Plaza, Surabaya', 'lat' => -7.262500, 'lng' => 112.738000],
            ['name' => 'Simpang Lima, Semarang', 'lat' => -6.990400, 'lng' => 110.422900],
            ['name' => 'Pantai Kuta, Badung, Bali', 'lat' => -8.718500, 'lng' => 115.168600],
            ['name' => 'Bandara Internasional Soekarno-Hatta (CGK)', 'lat' => -6.125600, 'lng' => 106.655900]
        ];

        $lowerQuery = strtolower($query);
        $matches = [];

        foreach ($locations as $loc) {
            if (strpos(strtolower($loc['name']), $lowerQuery) !== false) {
                $matches[] = [
                    'display_name' => $loc['name'],
                    'name' => $loc['name'],
                    'latitude' => $loc['lat'],
                    'longitude' => $loc['lng'],
                    'type' => 'landmark'
                ];
            }
        }

        return !empty($matches) ? $matches : [
            [
                'display_name' => "Titik simulasi untuk '{$query}' (Jakarta)",
                'name' => $query,
                'latitude' => -6.175392 + (rand(-50, 50) / 1000),
                'longitude' => 106.827153 + (rand(-50, 50) / 1000),
                'type' => 'simulated'
            ]
        ];
    }
}
