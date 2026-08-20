<?php

namespace App\Services;

use App\Models\RouteStep;
use App\Models\TollCalculationResult;

/**
 * Class TollRoadService
 *
 * Layanan domain untuk mendeteksi lintasan jalan tol dan menghitung estimasi tarif tol Golongan 1.
 */
class TollRoadService
{
    /** Rata-rata tarif tol per km Golongan 1 di Indonesia (Rp 1.100 / km) */
    public const DEFAULT_TOLL_RATE_PER_KM = 1100.0;

    private float $ratePerKm;

    public function __construct(float $ratePerKm = self::DEFAULT_TOLL_RATE_PER_KM)
    {
        $this->ratePerKm = $ratePerKm;
    }

    /**
     * Menganalisis langkah-langkah rute untuk mendeteksi segmen jalan tol dan estimasi biaya.
     *
     * @param array<RouteStep> $steps
     * @param string $mode
     * @return TollCalculationResult
     */
    public function analyzeTollSegments(array $steps, string $mode = 'car'): TollCalculationResult
    {
        // Hanya mobil yang diperkenankan masuk jalan tol
        if ($mode !== 'car' || empty($steps)) {
            return new TollCalculationResult(false, 0.0, 0.0, []);
        }

        $tollKeywords = ['tol', 'toll', 'highway', 'motorway', 'jalan bebas hambatan', 'layang'];
        $tollDistanceMeters = 0.0;
        $tollSegments = [];

        foreach ($steps as $step) {
            $street = strtolower($step->getStreetName());
            $instruction = strtolower($step->getInstruction());

            $isToll = false;

            // Jika nama jalan mengandung indikator tol
            foreach ($tollKeywords as $kw) {
                if (str_contains($street, $kw)) {
                    $isToll = true;
                    break;
                }
            }

            // Jika instruksi masuk tol atau susuri tol (dan bukan keluar tol)
            if (!$isToll && !str_contains($instruction, 'keluar') && !str_contains($instruction, 'exit')) {
                foreach ($tollKeywords as $kw) {
                    if (str_contains($instruction, $kw)) {
                        $isToll = true;
                        break;
                    }
                }
            }

            if ($isToll) {
                $tollDistanceMeters += $step->getDistanceMeters();
                $cleanName = !empty($step->getStreetName()) ? $step->getStreetName() : 'Jalan Tol';
                if (!in_array($cleanName, $tollSegments, true)) {
                    $tollSegments[] = $cleanName;
                }
            }
        }

        $tollDistanceKm = $tollDistanceMeters / 1000.0;
        $hasToll = ($tollDistanceKm >= 0.5); // Minimal 500m tol terdeteksi
        $estimatedCost = $hasToll ? ($tollDistanceKm * $this->ratePerKm) : 0.0;

        return new TollCalculationResult(
            $hasToll,
            $tollDistanceKm,
            $estimatedCost,
            $tollSegments
        );
    }

    /**
     * Mencari simpul gerbang/ruas jalan tol terdekat yang berada di koridor antara titik awal dan titik tujuan.
     *
     * @param \App\Models\Coordinates $origin
     * @param \App\Models\Coordinates $destination
     * @return \App\Models\Coordinates|null
     */
    public function findNearestTollNode(\App\Models\Coordinates $origin, \App\Models\Coordinates $destination): ?\App\Models\Coordinates
    {
        $corridorNodes = [
            // Jabodetabek Tol Dalam Kota & Lingkar
            ['lat' => -6.1950, 'lng' => 106.7980, 'name' => 'Tol Tomang / Slipi'],
            ['lat' => -6.2150, 'lng' => 106.8150, 'name' => 'Tol Semanggi'],
            ['lat' => -6.2420, 'lng' => 106.8580, 'name' => 'Tol Cawang'],
            ['lat' => -6.1400, 'lng' => 106.8650, 'name' => 'Tol Cempaka Putih / Ir Wiyoto Wiyono'],
            ['lat' => -6.1200, 'lng' => 106.7300, 'name' => 'Tol Bandara Soetta / Prof Sedyatmo'],
            ['lat' => -6.2950, 'lng' => 106.8200, 'name' => 'Tol JORR TB Simatupang'],
            ['lat' => -6.1850, 'lng' => 106.7350, 'name' => 'Tol JORR Kembangan / Puri'],
            ['lat' => -6.1700, 'lng' => 106.9400, 'name' => 'Tol JORR Cakung'],

            // Tol Jagorawi
            ['lat' => -6.3700, 'lng' => 106.8900, 'name' => 'Tol Jagorawi Cibubur'],
            ['lat' => -6.4900, 'lng' => 106.8600, 'name' => 'Tol Jagorawi Sentul'],
            ['lat' => -6.5900, 'lng' => 106.8300, 'name' => 'Tol Jagorawi Bogor'],

            // Tol Jakarta - Cikampek / Cipularang
            ['lat' => -6.2450, 'lng' => 106.9100, 'name' => 'Tol Jakarta - Cikampek Bekasi'],
            ['lat' => -6.3050, 'lng' => 107.1350, 'name' => 'Tol Cikarang Utama'],
            ['lat' => -6.3750, 'lng' => 107.2950, 'name' => 'Tol Karawang Timur'],
            ['lat' => -6.8900, 'lng' => 107.5600, 'name' => 'Tol Pasteur Bandung'],

            // Tol Jawa Tengah & Timur
            ['lat' => -6.9900, 'lng' => 110.4200, 'name' => 'Tol Krapyak Semarang'],
            ['lat' => -7.5500, 'lng' => 110.8200, 'name' => 'Tol Solo Kertosono'],
            ['lat' => -7.3300, 'lng' => 112.7200, 'name' => 'Tol Waru Surabaya'],
            ['lat' => -7.9200, 'lng' => 112.6600, 'name' => 'Tol Singosari Malang']
        ];

        $minLat = min($origin->getLatitude(), $destination->getLatitude()) - 0.08;
        $maxLat = max($origin->getLatitude(), $destination->getLatitude()) + 0.08;
        $minLng = min($origin->getLongitude(), $destination->getLongitude()) - 0.08;
        $maxLng = max($origin->getLongitude(), $destination->getLongitude()) + 0.08;

        $bestNode = null;
        $bestScore = PHP_FLOAT_MAX;

        foreach ($corridorNodes as $node) {
            $nLat = $node['lat'];
            $nLng = $node['lng'];

            // Periksa apakah titik berada dalam bounding box koridor perjalanan
            if ($nLat >= $minLat && $nLat <= $maxLat && $nLng >= $minLng && $nLng <= $maxLng) {
                // Jarak ke titik tengah rute
                $midLat = ($origin->getLatitude() + $destination->getLatitude()) / 2.0;
                $midLng = ($origin->getLongitude() + $destination->getLongitude()) / 2.0;

                $distToMid = hypot($nLat - $midLat, $nLng - $midLng);
                if ($distToMid < $bestScore) {
                    $bestScore = $distToMid;
                    $bestNode = new \App\Models\Coordinates($nLat, $nLng);
                }
            }
        }

        return $bestNode;
    }
}
