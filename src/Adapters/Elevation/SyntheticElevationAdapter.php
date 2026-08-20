<?php

namespace App\Adapters\Elevation;

use App\Contracts\ElevationProviderInterface;
use App\Models\Coordinates;

/**
 * Class SyntheticElevationAdapter
 *
 * Adapter pemodelan topografi spasial offline berbasis koordinat lintang & bujur geografis Indonesia / Pulau Jawa.
 */
class SyntheticElevationAdapter implements ElevationProviderInterface
{
    private float $baseElevation;

    public function __construct(float $baseElevation = 15.0)
    {
        $this->baseElevation = $baseElevation;
    }

    /**
     * @inheritDoc
     */
    public function getElevations(array $coordinates): array
    {
        $elevations = [];
        foreach ($coordinates as $coord) {
            $lat = $coord->getLatitude();
            $lng = $coord->getLongitude();

            // Pemodelan topografi spasial: makin ke selatan (arah pegunungan), elevasi naik
            $southMountainSlope = max(0.0, (-6.15 - $lat) * 450.0);
            $localTerrainWave = sin($lat * 120.0) * 12.0 + cos($lng * 120.0) * 8.0;

            $elevation = max(2.0, 5.0 + $southMountainSlope + $localTerrainWave);
            $elevations[] = round($elevation, 1);
        }

        return $elevations;
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return true;
    }
}
