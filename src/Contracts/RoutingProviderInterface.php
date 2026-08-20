<?php

namespace App\Contracts;

use App\DTO\RouteCalculationRequest;
use App\Models\RouteAlternative;

/**
 * Interface RoutingProviderInterface
 *
 * Kontrak seam untuk adapter penyedia mesin perutean (Routing Engine).
 */
interface RoutingProviderInterface
{
    /**
     * Menghitung dan menghasilkan daftar alternatif rute perjalanan.
     *
     * @param RouteCalculationRequest $request
     * @return array<RouteAlternative>
     */
    public function calculate(RouteCalculationRequest $request): array;

    /**
     * Memeriksa apakah penyedia routing dapat digunakan.
     *
     * @return bool
     */
    public function isAvailable(): bool;

    /**
     * Nama unik penyedia routing.
     *
     * @return string
     */
    public function getName(): string;
}
