<?php

namespace App\Services;

use App\Adapters\Weather\OpenMeteoWeatherAdapter;
use App\Adapters\Weather\SyntheticWeatherAdapter;
use App\Contracts\WeatherProviderInterface;
use App\Models\Coordinates;
use App\Models\RouteWeatherInfo;

/**
 * Class WeatherService
 *
 * Layanan domain untuk menganalisis kondisi cuaca lintasan perjalanan dan menghasilkan rekomendasi keselamatan.
 */
class WeatherService
{
    private WeatherProviderInterface $provider;

    public function __construct(?WeatherProviderInterface $provider = null)
    {
        $this->provider = $provider ?? new OpenMeteoWeatherAdapter();
    }

    /**
     * Menganalisis kondisi cuaca di koridor rute (titik awal, titik tengah, titik tujuan).
     *
     * @param array<Coordinates> $coordinates
     * @param string $mode
     * @return RouteWeatherInfo
     */
    public function analyzeRouteWeather(array $coordinates, string $mode = 'car'): RouteWeatherInfo
    {
        if (empty($coordinates)) {
            return new RouteWeatherInfo();
        }

        // Sampling titik tengah rute untuk kondisi meteorologis koridor
        $midIndex = (int) floor(count($coordinates) / 2);
        $samplePoint = $coordinates[$midIndex] ?? $coordinates[0];

        try {
            $weatherData = $this->provider->fetchCurrentWeather($samplePoint);
        } catch (\Throwable $e) {
            $fallback = new SyntheticWeatherAdapter();
            $weatherData = $fallback->fetchCurrentWeather($samplePoint);
        }

        $temp = (float) ($weatherData['temperature'] ?? 29.0);
        $code = (int) ($weatherData['weather_code'] ?? 1);
        $precip = (float) ($weatherData['precipitation'] ?? 0.0);

        [$label, $icon, $isRainy] = $this->interpretWmoWeatherCode($code, $precip);

        // Buat alert keselamatan rute
        $safetyAlert = null;
        if ($isRainy || $precip >= 2.0) {
            if ($mode === 'motorcycle') {
                $safetyAlert = "⚠️ Peringatan Cuaca Hujan: Jalanan licin & visibilitas menurun. Gunakan jas hujan, kurangi kecepatan, dan hindari pengereman mendadak di marka jalan!";
            } elseif ($mode === 'car') {
                $safetyAlert = "🌧️ Peringatan Jalan Licin: Potensi genangan air (aquaplaning). Jaga jarak pengereman aman dan nyalakan lampu utama!";
            } else {
                $safetyAlert = "☔ Peringatan Hujan: Siapkan payung / pelindung hujan dan berhati-hati saat melintasi trotoar licin!";
            }
        } elseif ($temp >= 34.0) {
            $safetyAlert = "☀️ Cuaca Sangat Terik ({$temp}°C): Pastikan sistem pendingin (AC) aktif dan jaga hidrasi tubuh selama perjalanan.";
        }

        return new RouteWeatherInfo(
            $temp,
            $code,
            $label,
            $icon,
            $precip,
            $isRainy,
            $safetyAlert
        );
    }

    /**
     * Memetakan kode cuaca standar WMO (World Meteorological Organization) ke label & ikon.
     *
     * @param int $code
     * @param float $precip
     * @return array{0: string, 1: string, 2: bool}
     */
    private function interpretWmoWeatherCode(int $code, float $precip): array
    {
        return match ($code) {
            0 => ['Cerah', 'fa-solid fa-sun', false],
            1 => ['Sebagian Cerah', 'fa-solid fa-cloud-sun', false],
            2 => ['Sebagian Berawan', 'fa-solid fa-cloud-sun', false],
            3 => ['Berawan Tebal', 'fa-solid fa-cloud', false],
            45, 48 => ['Berkabut', 'fa-solid fa-smog', false],
            51, 53, 55 => ['Gerimis Ringan', 'fa-solid fa-cloud-rain', true],
            56, 57 => ['Gerimis Dingin', 'fa-solid fa-cloud-rain', true],
            61 => ['Hujan Ringan', 'fa-solid fa-cloud-sun-rain', true],
            63 => ['Hujan Sedang', 'fa-solid fa-cloud-rain', true],
            65 => ['Hujan Lebat', 'fa-solid fa-cloud-showers-heavy', true],
            80, 81 => ['Hujan Lokal / Sporadis', 'fa-solid fa-cloud-showers-heavy', true],
            82 => ['Hujan Deras Disertai Angin', 'fa-solid fa-cloud-showers-heavy', true],
            95, 96, 99 => ['Badai Petir & Guntur', 'fa-solid fa-bolt-lightning', true],
            default => ($precip > 0.5) ? ['Hujan Ringan', 'fa-solid fa-cloud-rain', true] : ['Cerah Berawan', 'fa-solid fa-cloud-sun', false]
        };
    }
}
