<?php

namespace App\Services;

/**
 * Class TrafficService
 * 
 * Layanan untuk menghitung pemodelan kemacetan lalu lintas berbasis waktu (Time-of-Day Traffic) dan dampaknya terhadap durasi serta konsumsi BBM.
 */
class TrafficService
{
    public const LEVEL_FREE_FLOW = 'Lancar';
    public const LEVEL_MODERATE = 'Padat Sedang';
    public const LEVEL_HEAVY = 'Macet Padat';
    public const LEVEL_SEVERE = 'Macet Total';

    /**
     * Menganalisis kondisi kemacetan dan menghitung penyesuaian waktu serta penalti BBM.
     *
     * @param string $departureTime Pilihan waktu ('now', 'morning_rush', 'evening_rush', 'off_peak', atau 'HH:MM')
     * @param string $mode Moda transportasi ('car', 'motorcycle', 'foot')
     * @param string $routeType Tipe rute (FastestRoute, FuelEfficientRoute, AlleyAlternativeRoute)
     * @param float $baseDurationSeconds Durasi dasar tanpa macet dalam detik
     * @param float $alleyPercentage Persentase jalan tikus (0 - 100)
     * @return array<string, mixed>
     */
    public function analyzeTraffic(
        string $departureTime,
        string $mode,
        string $routeType,
        float $baseDurationSeconds,
        float $alleyPercentage = 0.0
    ): array {
        // Pejalan kaki tidak terpengaruh kemacetan kendaraan
        if ($mode === 'foot') {
            return [
                'traffic_level' => self::LEVEL_FREE_FLOW,
                'traffic_color' => '#16a34a',
                'delay_seconds' => 0.0,
                'adjusted_duration_seconds' => $baseDurationSeconds,
                'delay_formatted' => '0 mnt',
                'fuel_idling_penalty_percent' => 0.0,
                'is_rush_hour' => false
            ];
        }

        // Tentukan jam keberangkatan
        $hour = $this->resolveHour($departureTime);
        $isMorningRush = ($hour >= 7 && $hour <= 9);
        $isEveningRush = ($hour >= 16 && $hour <= 19);
        $isRushHour = $isMorningRush || $isEveningRush;
        $isMidday = ($hour >= 10 && $hour <= 15);

        // Faktor kemacetan dasar berdasarkan jam
        $baseDelayRatio = 0.0;
        $trafficLevel = self::LEVEL_FREE_FLOW;
        $trafficColor = '#16a34a'; // Hijau

        if ($isEveningRush) {
            $baseDelayRatio = 1.10; // +110% waktu tempuh di jam pulang kantor
            $trafficLevel = self::LEVEL_SEVERE;
            $trafficColor = '#dc2626'; // Merah
        } elseif ($isMorningRush) {
            $baseDelayRatio = 0.90; // +90% waktu tempuh di jam berangkat kantor
            $trafficLevel = self::LEVEL_HEAVY;
            $trafficColor = '#ea580c'; // Oranye
        } elseif ($isMidday) {
            $baseDelayRatio = 0.25; // +25% waktu tempuh di siang hari
            $trafficLevel = self::LEVEL_MODERATE;
            $trafficColor = '#eab308'; // Kuning
        } else {
            $baseDelayRatio = 0.05; // Lancar di malam/dini hari
            $trafficLevel = self::LEVEL_FREE_FLOW;
            $trafficColor = '#16a34a'; // Hijau
        }

        // Modifikasi faktor kemacetan berdasarkan moda dan tipe rute
        $delayMultiplier = 1.0;
        $idlingFuelMultiplier = 1.0;

        if ($mode === 'motorcycle') {
            // Motor lebih lincah menyalip saat macet jalan utama
            $delayMultiplier = 0.50; 

            // Jika motor melewati rute jalan tikus saat jam sibuk, kelambatan jauh lebih kecil
            if ($routeType === 'AlleyAlternativeRoute' && $isRushHour) {
                $delayMultiplier = 0.25;
            }
        } elseif ($mode === 'car') {
            // Mobil di jalan utama terkena dampak penuh kemacetan
            if ($routeType === 'FastestRoute') {
                $delayMultiplier = 1.20;
            } elseif ($routeType === 'AlleyAlternativeRoute' && $isRushHour) {
                // Mobil di gang sempit saat jam sibuk rawan terjebak papasan
                $delayMultiplier = 1.35;
                $idlingFuelMultiplier = 1.40;
            }
        }

        $finalDelayRatio = $baseDelayRatio * $delayMultiplier;
        $delaySeconds = $baseDurationSeconds * $finalDelayRatio;
        $adjustedDurationSeconds = $baseDurationSeconds + $delaySeconds;

        // Penalti pemborosan bensin akibat idling dan stop-and-go saat macet (+10% s.d. +45%)
        $fuelIdlingPenalty = min(0.50, max(0.0, $finalDelayRatio * 0.35 * $idlingFuelMultiplier));

        $delayMinutes = round($delaySeconds / 60);

        return [
            'traffic_level' => $trafficLevel,
            'traffic_color' => $trafficColor,
            'delay_seconds' => round($delaySeconds, 1),
            'adjusted_duration_seconds' => round($adjustedDurationSeconds, 1),
            'delay_formatted' => $delayMinutes > 0 ? "+{$delayMinutes} mnt" : "Lancar",
            'fuel_idling_penalty_percent' => round($fuelIdlingPenalty * 100, 1),
            'fuel_idling_penalty_ratio' => $fuelIdlingPenalty,
            'is_rush_hour' => $isRushHour
        ];
    }

    /**
     * Mengonversi parameter waktu keberangkatan ke jam desimal.
     */
    private function resolveHour(string $departureTime): int
    {
        return match ($departureTime) {
            'morning_rush' => 8,
            'evening_rush' => 17,
            'off_peak' => 22,
            'midday' => 12,
            'now' => (int) date('G'), // Jam saat ini (0 - 23)
            default => strpos($departureTime, ':') !== false ? (int) explode(':', $departureTime)[0] : (int) date('G')
        };
    }
}
