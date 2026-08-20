<?php

namespace Tests\Unit;

use App\Services\TrafficService;

/**
 * Class TrafficServiceTest
 * 
 * Pengujian unit untuk analisis kemacetan jam sibuk dan penalti BBM.
 */
class TrafficServiceTest
{
    public function testMorningRushHourDelayAndFuelPenalty(): void
    {
        $service = new TrafficService();
        $baseDuration = 1000.0; // Detik

        $carRush = $service->analyzeTraffic('morning_rush', 'car', 'FastestRoute', $baseDuration);

        assert($carRush['adjusted_duration_seconds'] > $baseDuration, "Waktu jam sibuk mobil harus bertambah");
        assert($carRush['is_rush_hour'] === true, "Harus terdeteksi sebagai jam sibuk");
        assert($carRush['fuel_idling_penalty_percent'] > 0, "Harus ada penalti bahan bakar idling macet");
    }

    public function testMotorcycleAlleyAdvantageDuringRushHour(): void
    {
        $service = new TrafficService();
        $baseDuration = 1000.0;

        $motorMain = $service->analyzeTraffic('evening_rush', 'motorcycle', 'FastestRoute', $baseDuration);
        $motorAlley = $service->analyzeTraffic('evening_rush', 'motorcycle', 'AlleyAlternativeRoute', $baseDuration, 60.0);

        assert($motorAlley['adjusted_duration_seconds'] < $motorMain['adjusted_duration_seconds'], "Motor di jalan tikus saat jam sibuk harus mengalami kelambatan lebih sedikit dibanding jalan utama");
    }

    public function testFootModeHasNoDelay(): void
    {
        $service = new TrafficService();
        $foot = $service->analyzeTraffic('evening_rush', 'foot', 'FastestRoute', 1000.0);

        assert($foot['adjusted_duration_seconds'] === 1000.0, "Pejalan kaki tidak boleh terkena kelambatan macet kendaraan");
    }
}
