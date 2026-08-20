<?php

$originLng = 106.827153;
$originLat = -6.175392;
$destLng = 106.833000;
$destLat = -6.166000;

// Test OSRM Dedicated Foot Router (routing.openstreetmap.de)
$url = "https://routing.openstreetmap.de/routed-foot/route/v1/foot/{$originLng},{$originLat};{$destLng},{$destLat}?overview=full&geometries=geojson&steps=true";

echo "Testing URL: {$url}\n";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 5,
    CURLOPT_USERAGENT => 'SimpleMaps/2.0 (Testing Foot Routing)'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: {$httpCode}\n";
$data = json_decode($response, true);
if ($httpCode === 200 && isset($data['routes'][0])) {
    $r = $data['routes'][0];
    echo "Distance: " . $r['distance'] . " m\n";
    echo "Duration: " . $r['duration'] . " s\n";
    echo "Coordinates count: " . count($r['geometry']['coordinates']) . "\n";
    echo "Steps count: " . count($r['legs'][0]['steps']) . "\n";
    foreach (array_slice($r['legs'][0]['steps'], 0, 5) as $s) {
        echo " - " . ($s['name'] ?: 'Jalan Tanpa Nama') . " (" . $s['maneuver']['type'] . ", " . $s['distance'] . "m)\n";
    }
} else {
    echo "Response: " . substr($response, 0, 200) . "\n";
}
