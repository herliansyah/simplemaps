<?php

namespace App\Contracts;

use App\Models\Coordinates;

/**
 * Interface WeatherProviderInterface
 *
 * Kontrak seam untuk penyedia data prakiraan cuaca (Open-Meteo Weather API / Offline Synthetic).
 */
interface WeatherProviderInterface
{
    /**
     * Mengambil data cuaca real-time untuk koordinat titik tertentu.
     *
     * @param Coordinates $location
     * @return array{temperature: float, weather_code: int, precipitation: float, wind_speed: float}
     */
    public function fetchCurrentWeather(Coordinates $location): array;

    /**
     * Memeriksa ketersediaan penyedia layanan cuaca.
     *
     * @return bool
     */
    public function isAvailable(): bool;
}
