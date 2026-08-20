<?php

namespace App\Adapters\Elevation;

use App\Contracts\ElevationProviderInterface;
use App\Models\Coordinates;

/**
 * Class OpenMeteoElevationAdapter
 *
 * Adapter untuk mengambil model elevasi digital satelit nyata (SRTM / Copernicus DEM) dari Open-Meteo Elevation API.
 */
class OpenMeteoElevationAdapter implements ElevationProviderInterface
{
    private string $baseUrl;
    private int $timeoutSeconds;

    public function __construct(
        string $baseUrl = 'https://api.open-meteo.com/v1/elevation',
        int $timeoutSeconds = 4
    ) {
        $this->baseUrl = $baseUrl;
        $this->timeoutSeconds = $timeoutSeconds;
    }

    /**
     * @inheritDoc
     */
    public function getElevations(array $coordinates): array
    {
        $count = count($coordinates);
        if ($count === 0) {
            return [];
        }

        $lats = [];
        $lngs = [];
        foreach ($coordinates as $c) {
            $lats[] = round($c->getLatitude(), 5);
            $lngs[] = round($c->getLongitude(), 5);
        }

        $latStr = implode(',', $lats);
        $lngStr = implode(',', $lngs);
        $url = "{$this->baseUrl}?latitude={$latStr}&longitude={$lngStr}";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_USERAGENT => 'SimpleMaps-App/2.0 (Open-Meteo Elevation Engine)'
        ]);

        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200 && $res) {
            $json = json_decode($res, true);
            if (isset($json['elevation']) && is_array($json['elevation'])) {
                return array_map('floatval', $json['elevation']);
            }
        }

        return [];
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return true;
    }
}
