<?php

namespace App\Models;

/**
 * Class RoutePlan
 *
 * Domain Aggregate Root yang mengenkapsulasi keseluruhan hasil kalkulasi rute cerdas,
 * daftar alternatif rute, informasi optimasi TSP, serta ringkasan komparasi efisiensi BBM.
 */
class RoutePlan
{
    /** @var array<RouteAlternative> */
    private array $routes;
    private ?array $optimizationInfo;
    private string $mode;
    private ?RouteComparison $comparison;

    /**
     * @param array<RouteAlternative> $routes
     * @param array|null $optimizationInfo
     * @param string $mode
     */
    public function __construct(
        array $routes,
        ?array $optimizationInfo = null,
        string $mode = 'car'
    ) {
        $this->routes = $routes;
        $this->optimizationInfo = $optimizationInfo;
        $this->mode = $mode;
        $this->comparison = $this->calculateComparison();
    }

    /**
     * @return array<RouteAlternative>
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }

    public function getOptimizationInfo(): ?array
    {
        return $this->optimizationInfo;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function getComparison(): ?RouteComparison
    {
        return $this->comparison;
    }

    /**
     * Menghitung perbandingan finansial & waktu antara rute tercepat dan terhemat.
     */
    private function calculateComparison(): ?RouteComparison
    {
        if (count($this->routes) < 2) {
            return null;
        }

        $fastest = $this->routes[0] ?? null;
        $eco = $this->routes[1] ?? null;

        if (!$fastest || !$eco) {
            return null;
        }

        $timeDiffSeconds = $eco->getDurationSeconds() - $fastest->getDurationSeconds();
        $costDiffIdr = 0.0;
        $litersSaved = 0.0;

        if ($this->mode !== 'foot') {
            $fastestCost = $fastest->getFuelCalculation()->getTotalCostRupiah();
            $ecoCost = $eco->getFuelCalculation()->getTotalCostRupiah();
            $costDiffIdr = (float) ($fastestCost - $ecoCost);

            $fastestLiters = $fastest->getFuelCalculation()->getTotalConsumptionLiters();
            $ecoLiters = $eco->getFuelCalculation()->getTotalConsumptionLiters();
            $litersSaved = max(0.0, $fastestLiters - $ecoLiters);
        }

        $recommendedId = ($costDiffIdr > 2000.0) ? $eco->getId() : $fastest->getId();

        return new RouteComparison(
            $recommendedId,
            $litersSaved,
            $costDiffIdr,
            $timeDiffSeconds / 60.0
        );
    }

    public function toArray(): array
    {
        $routesOutput = [];
        foreach ($this->routes as $route) {
            $routesOutput[] = $route->toArray();
        }

        return [
            'routes_count' => count($routesOutput),
            'optimization_info' => $this->optimizationInfo,
            'routes' => $routesOutput,
            'comparison' => $this->comparison ? $this->comparison->toArray() : []
        ];
    }
}
