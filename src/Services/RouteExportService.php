<?php

namespace App\Services;

use App\Models\Coordinates;
use App\Models\RouteAlternative;

/**
 * Class RouteExportService
 *
 * Layanan domain untuk mengonversi data rute perjalanan menjadi format berkas standar GPX 1.1 dan GeoJSON RFC 7946.
 */
class RouteExportService
{
    /**
     * Mengekspor objek rute menjadi string berkas XML GPX 1.1 standar GPS.
     *
     * @param RouteAlternative $route
     * @return string
     */
    public function exportToGpx(RouteAlternative $route): string
    {
        $title = htmlspecialchars($route->getTitle(), ENT_XML1, 'UTF-8');
        $desc = htmlspecialchars($route->getDescription(), ENT_XML1, 'UTF-8');
        $timeIso = gmdate('Y-m-d\TH:i:s\Z');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<gpx version="1.1" creator="SimpleMaps Smart Routing Engine (v2.1)" xmlns="http://www.topografix.com/GPX/1/1" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://www.topografix.com/GPX/1/1 http://www.topografix.com/GPX/1/1/gpx.xsd">' . "\n";
        
        $xml .= "  <metadata>\n";
        $xml .= "    <name>{$title}</name>\n";
        $xml .= "    <desc>{$desc}</desc>\n";
        $xml .= "    <time>{$timeIso}</time>\n";
        $xml .= "  </metadata>\n\n";

        // 1. Export Waypoints (Instruksi Langkah Belokan)
        foreach ($route->getSteps() as $step) {
            $stepCoord = $step->getCoordinates();
            if ($stepCoord instanceof Coordinates) {
                $lat = $stepCoord->getLatitude();
                $lon = $stepCoord->getLongitude();
                $stepName = htmlspecialchars($step->getStreetName() ?: 'Belokan', ENT_XML1, 'UTF-8');
                $stepDesc = htmlspecialchars($step->getInstruction(), ENT_XML1, 'UTF-8');
                $ele = $stepCoord->getElevation() !== null ? "      <ele>{$stepCoord->getElevation()}</ele>\n" : "";

                $xml .= "  <wpt lat=\"{$lat}\" lon=\"{$lon}\">\n";
                $xml .= $ele;
                $xml .= "    <name>{$stepName}</name>\n";
                $xml .= "    <desc>{$stepDesc}</desc>\n";
                $xml .= "    <sym>Navigational</sym>\n";
                $xml .= "  </wpt>\n";
            }
        }

        // 2. Export Track Segments (Polyline Lintasan Rute)
        $xml .= "\n  <trk>\n";
        $xml .= "    <name>{$title}</name>\n";
        $xml .= "    <desc>{$desc}</desc>\n";
        $xml .= "    <type>{$route->getType()}</type>\n";
        $xml .= "    <trkseg>\n";

        foreach ($route->getCoordinates() as $coord) {
            if ($coord instanceof Coordinates) {
                $lat = $coord->getLatitude();
                $lon = $coord->getLongitude();
                $ele = $coord->getElevation() !== null ? "        <ele>{$coord->getElevation()}</ele>\n" : "";

                $xml .= "      <trkpt lat=\"{$lat}\" lon=\"{$lon}\">\n";
                $xml .= $ele;
                $xml .= "      </trkpt>\n";
            }
        }

        $xml .= "    </trkseg>\n";
        $xml .= "  </trk>\n";
        $xml .= "</gpx>";

        return $xml;
    }

    /**
     * Mengekspor objek rute menjadi string GeoJSON FeatureCollection standar RFC 7946.
     *
     * @param RouteAlternative $route
     * @return string
     */
    public function exportToGeoJson(RouteAlternative $route): string
    {
        $lineCoordinates = [];
        foreach ($route->getCoordinates() as $coord) {
            if ($coord instanceof Coordinates) {
                $pt = [$coord->getLongitude(), $coord->getLatitude()];
                if ($coord->getElevation() !== null) {
                    $pt[] = round($coord->getElevation(), 1);
                }
                $lineCoordinates[] = $pt;
            }
        }

        $features = [];

        // 1. Feature LineString Utama
        $features[] = [
            'type' => 'Feature',
            'properties' => [
                'id' => $route->getId(),
                'type' => $route->getType(),
                'title' => $route->getTitle(),
                'description' => $route->getDescription(),
                'distance_meters' => $route->getDistanceMeters(),
                'duration_seconds' => $route->getDurationSeconds(),
                'elevation' => $route->getElevationProfile()->toArray(),
                'fuel' => $route->getFuelCalculation() ? $route->getFuelCalculation()->toArray() : null,
                'toll' => $route->getTollCalculation() ? $route->getTollCalculation()->toArray() : null,
                'weather' => $route->getWeatherInfo() ? $route->getWeatherInfo()->toArray() : null,
                'color' => $route->getColor()
            ],
            'geometry' => [
                'type' => 'LineString',
                'coordinates' => $lineCoordinates
            ]
        ];

        // 2. Feature Points untuk setiap langkah manuver belokan
        foreach ($route->getSteps() as $idx => $step) {
            $c = $step->getCoordinates();
            if ($c instanceof Coordinates) {
                $features[] = [
                    'type' => 'Feature',
                    'properties' => [
                        'step_index' => $idx + 1,
                        'street_name' => $step->getStreetName(),
                        'instruction' => $step->getInstruction(),
                        'maneuver' => $step->getManeuverType(),
                        'distance_meters' => $step->getDistanceMeters()
                    ],
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [$c->getLongitude(), $c->getLatitude()]
                    ]
                ];
            }
        }

        $geoJson = [
            'type' => 'FeatureCollection',
            'metadata' => [
                'creator' => 'SimpleMaps Route Intelligence Engine',
                'exported_at' => gmdate('Y-m-d\TH:i:s\Z'),
                'route_id' => $route->getId(),
                'title' => $route->getTitle()
            ],
            'features' => $features
        ];

        return json_encode($geoJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
