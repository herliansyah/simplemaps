<?php

namespace App\Controllers;

use App\DTO\RouteCalculationRequest;
use App\Models\Coordinates;
use App\Models\ElevationProfile;
use App\Models\FuelCalculationResult;
use App\Models\Maneuver;
use App\Models\RouteAlternative;
use App\Models\RouteStep;
use App\Models\RouteWeatherInfo;
use App\Models\TollCalculationResult;
use App\Services\RouteExportService;

/**
 * Class RouteExportController
 *
 * Controller untuk menangani endpoint ekspor rute ke format GPX 1.1 dan GeoJSON standar.
 */
class RouteExportController
{
    private RouteExportService $exportService;

    public function __construct(?RouteExportService $exportService = null)
    {
        $this->exportService = $exportService ?? new RouteExportService();
    }

    /**
     * Endpoint POST /api/routes/export/gpx
     */
    public function exportGpx(): void
    {
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true) ?? [];

        $route = $this->parseRouteFromPayload($data);
        if (!$route) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Data rute tidak valid untuk diekspor.']);
            return;
        }

        $filename = 'simplemaps_route_' . date('Ymd_His') . '.gpx';
        $gpxContent = $this->exportService->exportToGpx($route);

        header('Content-Type: application/gpx+xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($gpxContent));
        echo $gpxContent;
        exit;
    }

    /**
     * Endpoint POST /api/routes/export/geojson
     */
    public function exportGeoJson(): void
    {
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true) ?? [];

        $route = $this->parseRouteFromPayload($data);
        if (!$route) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Data rute tidak valid untuk diekspor.']);
            return;
        }

        $filename = 'simplemaps_route_' . date('Ymd_His') . '.geojson';
        $geoJsonContent = $this->exportService->exportToGeoJson($route);

        header('Content-Type: application/geo+json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($geoJsonContent));
        echo $geoJsonContent;
        exit;
    }

    /**
     * Merekonstruksi objek RouteAlternative dari payload JSON.
     *
     * @param array $data
     * @return RouteAlternative|null
     */
    private function parseRouteFromPayload(array $data): ?RouteAlternative
    {
        $routeData = $data['route'] ?? $data;
        if (empty($routeData['coordinates']) || !is_array($routeData['coordinates'])) {
            return null;
        }

        $coords = [];
        foreach ($routeData['coordinates'] as $c) {
            if ($c instanceof Coordinates) {
                $coords[] = $c;
            } elseif (is_array($c)) {
                try {
                    $coords[] = Coordinates::fromArray($c);
                } catch (\Throwable $e) {
                    if (isset($c[0], $c[1])) {
                        $coords[] = new Coordinates((float) $c[0], (float) $c[1], isset($c[2]) ? (float) $c[2] : null);
                    }
                }
            }
        }

        if (empty($coords)) {
            return null;
        }

        $elevationData = $routeData['elevation_profile'] ?? [];
        $elevation = new ElevationProfile(
            (float) ($elevationData['total_ascent_meters'] ?? 0.0),
            (float) ($elevationData['total_descent_meters'] ?? 0.0),
            (float) ($elevationData['max_elevation_meters'] ?? 0.0),
            (float) ($elevationData['min_elevation_meters'] ?? 0.0),
            (float) ($elevationData['avg_slope_percentage'] ?? 0.0),
            $elevationData['steep_slopes'] ?? [],
            $elevationData['elevation_points'] ?? []
        );

        $steps = [];
        foreach ($routeData['steps'] ?? [] as $st) {
            $stCoord = null;
            if (!empty($st['coordinates'])) {
                if ($st['coordinates'] instanceof Coordinates) {
                    $stCoord = $st['coordinates'];
                } elseif (is_array($st['coordinates'])) {
                    try {
                        $stCoord = Coordinates::fromArray($st['coordinates']);
                    } catch (\Throwable $e) {
                        if (isset($st['coordinates'][0], $st['coordinates'][1])) {
                            $stCoord = new Coordinates((float) $st['coordinates'][0], (float) $st['coordinates'][1]);
                        }
                    }
                }
            }

            $steps[] = new RouteStep(
                $st['instruction'] ?? '',
                (float) ($st['distance_meters'] ?? 0.0),
                (float) ($st['duration_seconds'] ?? 0.0),
                $st['street_name'] ?? '',
                $st['maneuver_type'] ?? ($st['maneuver'] ?? Maneuver::STRAIGHT),
                $stCoord
            );
        }

        $tollCalc = null;
        if (!empty($routeData['toll_calculation'])) {
            $t = $routeData['toll_calculation'];
            $tollCalc = new TollCalculationResult(
                (bool) ($t['has_toll'] ?? false),
                (float) ($t['toll_distance_km'] ?? 0.0),
                (float) ($t['estimated_toll_cost_idr'] ?? 0.0),
                $t['toll_segments'] ?? []
            );
        }

        $weatherInfo = null;
        if (!empty($routeData['weather_info'])) {
            $w = $routeData['weather_info'];
            $weatherInfo = new RouteWeatherInfo(
                (float) ($w['temperature_celsius'] ?? 29.0),
                (int) ($w['weather_code'] ?? 1),
                $w['condition_label'] ?? 'Cerah',
                $w['weather_icon'] ?? 'fa-solid fa-sun',
                (float) ($w['precipitation_mm'] ?? 0.0),
                (bool) ($w['is_rainy'] ?? false),
                $w['safety_alert'] ?? null
            );
        }

        return new RouteAlternative(
            $routeData['id'] ?? uniqid('export_'),
            $routeData['type'] ?? RouteAlternative::TYPE_FASTEST,
            $routeData['title'] ?? 'Rute Perjalanan SimpleMaps',
            $routeData['description'] ?? 'Rute cerdas hasil kalkulasi SimpleMaps',
            (float) ($routeData['distance_meters'] ?? 0.0),
            (float) ($routeData['duration_seconds'] ?? 0.0),
            $coords,
            $elevation,
            $steps,
            null,
            (float) ($routeData['alley_percentage'] ?? 0.0),
            $routeData['color'] ?? '#2563eb',
            $routeData['traffic_info'] ?? [],
            $tollCalc,
            $weatherInfo
        );
    }
}
