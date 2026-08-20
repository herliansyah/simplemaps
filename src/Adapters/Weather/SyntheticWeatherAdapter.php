<?php

namespace App\Adapters\Weather;

use App\Contracts\WeatherProviderInterface;
use App\Models\Coordinates;

/**
 * Class SyntheticWeatherAdapter
 *
 * Adapter cuaca sintetis offline untuk lingkungan pengujian unit dan fallback tanpa koneksi.
 */
class SyntheticWeatherAdapter implements WeatherProviderInterface
{
    /**
     * @inheritDoc
     */
    public function fetchCurrentWeather(Coordinates $location): array
    {
        // Model iklim tropis Indonesia berbasis elevasi
        $ele = $location->getElevation() ?? 10.0;
        // Penurunan suhu adiabatic ~0.65C per 100m elevasi
        $temp = max(18.0, 31.0 - ($ele / 100.0 * 0.65));

        return [
            'temperature' => round($temp, 1),
            'weather_code' => 1,
            'precipitation' => 0.0,
            'wind_speed' => 7.5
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
