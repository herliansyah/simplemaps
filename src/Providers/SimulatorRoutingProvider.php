<?php

namespace App\Providers;

use App\Contracts\RoutingProviderInterface;
use App\DTO\RouteCalculationRequest;
use App\Services\RoutingSimulator;

/**
 * Class SimulatorRoutingProvider
 *
 * Adapter penyedia perutean lokal menggunakan simulator mandiri (offline fallback).
 */
class SimulatorRoutingProvider implements RoutingProviderInterface
{
    private RoutingSimulator $simulator;

    public function __construct(RoutingSimulator $simulator)
    {
        $this->simulator = $simulator;
    }

    /**
     * @inheritDoc
     */
    public function calculate(RouteCalculationRequest $request): array
    {
        return $this->simulator->generateAlternatives(
            $request->getOrigin(),
            $request->getDestination(),
            $request->getWaypoints(),
            $request->getMode(),
            $request->getAlleyPreference(),
            $request->shouldAvoidSteepSlopes(),
            $request->getBaseFuelRate(),
            $request->getFuelType(),
            $request->getFuelPrice(),
            $request->getDepartureTime(),
            $request->getTollPreference()
        );
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return 'local_simulator';
    }
}
