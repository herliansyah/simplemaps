<?php

namespace App\Adapters\Weather;

use App\Contracts\WeatherProviderInterface;
use App\Models\Coordinates;

/**
 * Class OpenMeteoWeatherAdapter
 *
 * Adapter HTTP untuk mengambil prakiraan cuaca real-time dari Open-Meteo Forecast API tanpa API Key.
 */
class OpenMeteoWeatherAdapter implements WeatherProviderInterface
{
    private string $baseUrl;
    private int $timeoutSeconds;

    public function __construct(string $baseUrl = 'https://api.open-meteo.com/v1/forecast', int $timeoutSeconds = 4)
    {
        $this->baseUrl = $baseUrl;
        $this->timeoutSeconds = $timeoutSeconds;
    }

    /**
     * @inheritDoc
     */
    public function fetchCurrentWeather(Coordinates $location): array
    {
        $lat = $location->getLatitude();
        $lng = $location->getLongitude();

        $url = "{$this->baseUrl}?latitude={$lat}&longitude={$lng}&current=temperature_2m,relative_humidity_2m,precipitation,weather_code,wind_speed_10m&timezone=auto";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT => 'SimpleMaps-App/2.1 (Weather Client)',
            CURLOPT_TIMEOUT => $this->timeoutSeconds
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            $current = $data['current'] ?? [];

            if (!empty($current)) {
                return [
                    'temperature' => (float) ($current['temperature_2m'] ?? 29.0),
                    'weather_code' => (int) ($current['weather_code'] ?? 1),
                    'precipitation' => (float) ($current['precipitation'] ?? 0.0),
                    'wind_speed' => (float) ($current['wind_speed_10m'] ?? 5.0)
                ];
            }
        }

        // Fallback default jika gagal kueri
        return [
            'temperature' => 29.5,
            'weather_code' => 1,
            'precipitation' => 0.0,
            'wind_speed' => 6.0
        ];
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return true;
    }
}
