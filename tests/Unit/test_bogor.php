<?php

// Jakarta (Monas) ke Bogor (Kebun Raya)
$lats = [-6.175392, -6.350000, -6.500000, -6.600000];
$lngs = [106.827153, 106.840000, 106.820000, 106.797000];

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
curl_close($ch);

echo "Rute Jakarta ke Bogor: {$res}\n";
