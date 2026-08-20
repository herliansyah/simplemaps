<?php

$originLng = 106.827153;
$originLat = -6.175392;
$destLng = 106.833000;
$destLat = -6.166000;

function fetchJson($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_USERAGENT => 'SimpleMaps/2.0 (Testing Foot Routing)'
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode($res, true);
}

// 1. Ambil rute gang pejalan kaki riil dari OSM Foot Router
$footUrl = "https://routing.openstreetmap.de/routed-foot/route/v1/foot/{$originLng},{$originLat};{$destLng},{$destLat}?overview=full&geometries=geojson&steps=true";
$footData = fetchJson($footUrl);

// 2. Ambil rute jalan raya utama dari OSRM Car Router
$carUrl = "https://router.project-osrm.org/route/v1/driving/{$originLng},{$originLat};{$destLng},{$destLat}?overview=full&geometries=geojson&steps=true";
$carData = fetchJson($carUrl);

echo "Rute Gang Asli OSM Foot:\n";
echo "  Jarak: " . $footData['routes'][0]['distance'] . " m\n";
echo "  Jumlah Titik: " . count($footData['routes'][0]['geometry']['coordinates']) . "\n";
echo "  Langkah 1: " . $footData['routes'][0]['legs'][0]['steps'][0]['name'] . "\n\n";

echo "Rute Jalan Raya Utama (Car Router):\n";
echo "  Jarak: " . $carData['routes'][0]['distance'] . " m\n";
echo "  Jumlah Titik: " . count($carData['routes'][0]['geometry']['coordinates']) . "\n";
echo "  Langkah 1: " . $carData['routes'][0]['legs'][0]['steps'][0]['name'] . "\n";
