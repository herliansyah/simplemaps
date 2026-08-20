<?php

namespace Tests\Unit;

use App\Models\Coordinates;
use App\Services\ElevationService;

/**
 * Class ElevationServiceTest
 * 
 * Pengujian unit untuk ElevationService.
 */
class ElevationServiceTest
{
    public function testAnalyzeAscentDescentAndSteepSlopes(): void
    {
        $service = new ElevationService();

        // 3 titik koordinat bukit simulasi (Jarak ~1.1km)
        $coords = [
            new Coordinates(-6.1000, 106.1000, 10.0),
            new Coordinates(-6.1050, 106.1000, 70.0), // Naik 60 meter
            new Coordinates(-6.1100, 106.1000, 20.0), // Turun 50 meter
        ];

        $profile = $service->analyze($coords);

        assert($profile->getTotalAscent() >= 59.0 && $profile->getTotalAscent() <= 61.0, "Total ascent harus mendekati 60m");
        assert($profile->getTotalDescent() >= 49.0 && $profile->getTotalDescent() <= 51.0, "Total descent harus mendekati 50m");
        assert($profile->getMaxElevation() === 70.0, "Ketinggian maksimum harus 70m");
        assert($profile->getMinElevation() === 10.0, "Ketinggian minimum harus 10m");
        assert($profile->hasSteepSlopes() === true, "Harus mendeteksi tanjakan curam");
    }

    public function testSyntheticElevationsGeneration(): void
    {
        $service = new ElevationService();
        $coords = [
            new Coordinates(-6.1000, 106.1000),
            new Coordinates(-6.1050, 106.1050),
            new Coordinates(-6.1100, 106.1100)
        ];

        $withEle = $service->generateSyntheticElevations($coords, 20.0, 1.0);

        assert(count($withEle) === 3, "Jumlah koordinat harus tetap sama");
        assert($withEle[0]->getElevation() !== null, "Ketinggian sintetis harus terisi");
    }
}
