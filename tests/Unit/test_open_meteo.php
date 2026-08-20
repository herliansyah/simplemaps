<?php

$lats = [-6.175392, -6.185000, -6.200000, -6.227200];
$lngs = [106.827153, 106.820000, 106.810000, 106.797400];

$latStr = implode(',', $lats);
$lngStr = implode(',', $lngs);

$url = "https://api.open-meteo.com/v1/elevation?latitude={$latStr}&longitude={$lngStr}";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 4,
    CURLOPT_USERAGENT => 'SimpleMaps/2.0'
]);
$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: {$code}\n";
echo "Response: {$res}\n";
