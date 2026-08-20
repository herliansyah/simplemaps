<?php

namespace App\Contracts;

use App\Models\Coordinates;

/**
 * Interface ElevationProviderInterface
 *
 * Kontrak seam untuk penyedia data elevasi digital (DEM).
 */
interface ElevationProviderInterface
{
    /**
     * Mengambil elevasi (dalam satuan mdpl) untuk sekumpulan titik koordinat.
     *
     * @param array<Coordinates> $coordinates
     * @return array<float> Array elevasi yang berurutan sesuai titik koordinat
     */
    public function getElevations(array $coordinates): array;

    /**
     * Memeriksa ketersediaan penyedia data elevasi.
     *
     * @return bool
     */
    public function isAvailable(): bool;
}
