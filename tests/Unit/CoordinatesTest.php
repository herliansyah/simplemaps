<?php

namespace Tests\Unit;

use App\Models\Coordinates;
use InvalidArgumentException;

/**
 * Class CoordinatesTest
 * 
 * Pengujian unit untuk Value Object Coordinates.
 */
class CoordinatesTest
{
    public function testValidCoordinatesCreation(): void
    {
        $coord = new Coordinates(-6.175392, 106.827153, 14.5);

        assert($coord->getLatitude() === -6.175392, "Latitude harus sesuai");
        assert($coord->getLongitude() === 106.827153, "Longitude harus sesuai");
        assert($coord->getElevation() === 14.5, "Elevation harus sesuai");
    }

    public function testInvalidLatitudeThrowsException(): void
    {
        $thrown = false;
        try {
            new Coordinates(95.0, 106.0);
        } catch (InvalidArgumentException $e) {
            $thrown = true;
        }
        assert($thrown === true, "Latitude di luar -90 s.d 90 harus melempar exception");
    }

    public function testFromArrayGeoJson(): void
    {
        $coord = Coordinates::fromArray([106.827153, -6.175392, 20.0], true);
        assert($coord->getLatitude() === -6.175392, "GeoJSON urutan [lng, lat] harus ter-parse dengan benar");
        assert($coord->getLongitude() === 106.827153, "Longitude harus ter-parse dengan benar");
        assert($coord->getElevation() === 20.0, "Elevation harus ter-parse dengan benar");
    }
}
