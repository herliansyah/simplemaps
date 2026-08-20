<?php

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Models\Coordinates;
use App\Services\ElevationService;

$elevationService = new ElevationService();

// Kasus 1: Rute Dataran Rendah Jakarta (Monas ke Pasar Baru)
$coordsJakarta = [
    new Coordinates(-6.175392, 106.827153),
    new Coordinates(-6.170000, 106.830000),
    new Coordinates(-6.166000, 106.833000)
];

// Kasus 2: Rute Menanjak ke Bogor (Monas ke Bogor)
$coordsBogor = [
    new Coordinates(-6.175392, 106.827153),
    new Coordinates(-6.400000, 106.820000),
    new Coordinates(-6.600000, 106.797000)
];

$enrichedJakarta = $elevationService->enrichCoordinatesWithRealElevation($coordsJakarta);
$profileJakarta = $elevationService->analyze($enrichedJakarta);

$enrichedBogor = $elevationService->enrichCoordinatesWithRealElevation($coordsBogor);
$profileBogor = $elevationService->analyze($enrichedBogor);

echo "Profil Rute Jakarta:\n";
echo "  Min Elevasi: " . $profileJakarta->getMinElevation() . " mdpl\n";
echo "  Max Elevasi: " . $profileJakarta->getMaxElevation() . " mdpl\n";
echo "  Total Tanjakan: " . $profileJakarta->getTotalAscent() . " m\n\n";

echo "Profil Rute Bogor:\n";
echo "  Min Elevasi: " . $profileBogor->getMinElevation() . " mdpl\n";
echo "  Max Elevasi: " . $profileBogor->getMaxElevation() . " mdpl\n";
echo "  Total Tanjakan: " . $profileBogor->getTotalAscent() . " m\n\n";

// Profil keduanya TIDAK BOLEH SAMA
$isDifferent = (abs($profileBogor->getMaxElevation() - $profileJakarta->getMaxElevation()) > 50.0);

if (!$isDifferent) {
    echo "[FAIL/RED] Bug Terdeteksi: Profil elevasi rute A-B dan C-D masih identik atau tidak dinamis!\n";
    exit(1);
} else {
    echo "[PASS/GREEN] Sukses: Profil elevasi dinamis dan mencerminkan kontur bumi riil!\n";
    exit(0);
}
