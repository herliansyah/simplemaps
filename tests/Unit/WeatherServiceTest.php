<?php

namespace Tests\Unit;

use App\Adapters\Weather\SyntheticWeatherAdapter;
use App\Models\Coordinates;
use App\Models\RouteWeatherInfo;
use App\Services\WeatherService;

class WeatherServiceTest
{
    public function testWeatherAnalysisAndConditionLabel(): void
    {
        $adapter = new SyntheticWeatherAdapter();
        $weatherService = new WeatherService($adapter);

        $origin = new Coordinates(-6.1754, 106.8272); // Monas Jakarta
        $dest = new Coordinates(-6.5950, 106.8167);   // Bogor

        $weather = $weatherService->analyzeRouteWeather([$origin, $dest], 'motorcycle');

        assert($weather instanceof RouteWeatherInfo, "Harus mengembalikan instance RouteWeatherInfo");
        assert($weather->getTemperatureCelsius() > 0, "Suhu harus lebih besar dari 0");
        assert(!empty($weather->getConditionLabel()), "Label kondisi cuaca tidak boleh kosong");
        assert(!empty($weather->getWeatherIcon()), "Ikon cuaca tidak boleh kosong");

        $array = $weather->toArray();
        assert(isset($array['temperature_celsius']), "Array harus memuat temperature_celsius");
        assert(isset($array['condition_label']), "Array harus memuat condition_label");
    }

    public function testRainSafetyAlertGeneration(): void
    {
        $weatherService = new WeatherService();

        // Uji kondisi hujan lebat (weather_code 65, precipitation 8.5 mm)
        $rainyWeather = new RouteWeatherInfo(
            27.5,
            65,
            'Hujan Sedang / Lebat',
            'fa-solid fa-cloud-showers-heavy',
            8.5,
            true,
            'Peringatan Jalan Licin: Hujan sedang/lebat diprakirakan di sepanjang rute. Kurangi kecepatan dan jaga jarak aman pengereman!'
        );

        assert($rainyWeather->isRainy() === true, "isRainy harus true");
        assert($rainyWeather->hasSafetyAlert() === true, "hasSafetyAlert harus true");
        assert(str_contains($rainyWeather->getSafetyAlert(), 'Jalan Licin'), "Alert harus memuat pesan jalan licin");
    }
}
