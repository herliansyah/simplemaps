<?php

namespace Tests\Unit;

use App\DTO\RouteCalculationRequest;
use App\Models\Coordinates;

/**
 * Class RouteCalculationRequestDtoTest
 * 
 * Pengujian unit untuk DTO RouteCalculationRequest.
 */
class RouteCalculationRequestDtoTest
{
    public function testValidDtoCreationAndDefaults(): void
    {
        $origin = new Coordinates(-6.175392, 106.827153);
        $destination = new Coordinates(-6.227200, 106.797400);

        $dto = new RouteCalculationRequest($origin, $destination);

        assert($dto->getOrigin() === $origin, "Origin harus sesuai");
        assert($dto->getDestination() === $destination, "Destination harus sesuai");
        assert($dto->getMode() === 'car', "Default mode harus car");
        assert($dto->getAlleyPreference() === 'avoid', "Default alley harus avoid");
        assert($dto->getFuelType() === 'pertalite', "Default fuel harus pertalite");
        assert($dto->shouldOptimizeWaypoints() === false, "Default optimizeWaypoints false");
    }

    public function testFromArrayParsing(): void
    {
        $data = [
            'origin' => ['lat' => -6.175, 'lng' => 106.827],
            'destination' => ['lat' => -6.227, 'lng' => 106.797],
            'waypoints' => [
                ['lat' => -6.190, 'lng' => 106.810]
            ],
            'mode' => 'motorcycle',
            'optimize_waypoints' => true
        ];

        $dto = RouteCalculationRequest::fromArray($data);

        assert($dto->getMode() === 'motorcycle', "Mode harus motorcycle");
        assert(count($dto->getWaypoints()) === 1, "Waypoints harus berisi 1 titik");
        assert($dto->shouldOptimizeWaypoints() === true, "optimizeWaypoints harus bernilai true");
    }
}
