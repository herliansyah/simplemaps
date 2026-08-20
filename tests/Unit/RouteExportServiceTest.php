<?php

namespace Tests\Unit;

use App\Models\Coordinates;
use App\Models\ElevationProfile;
use App\Models\Maneuver;
use App\Models\RouteAlternative;
use App\Models\RouteStep;
use App\Services\RouteExportService;

class RouteExportServiceTest
{
    private function createDummyRoute(): RouteAlternative
    {
        $coords = [
            new Coordinates(-6.1754, 106.8272, 12.0),
            new Coordinates(-6.1800, 106.8250, 14.0),
            new Coordinates(-6.1950, 106.8210, 16.0)
        ];

        $elevation = new ElevationProfile(4.0, 0.0, 16.0, 12.0, 2.0, [], []);

        $steps = [
            new RouteStep("Mulai dari Monas ke Jl. Medan Merdeka", 500.0, 60.0, "Jl. Medan Merdeka", Maneuver::DEPART, $coords[0]),
            new RouteStep("Lurus terus di Jl. MH Thamrin", 1500.0, 180.0, "Jl. MH Thamrin", Maneuver::STRAIGHT, $coords[1]),
            new RouteStep("Tiba di Bundaran HI", 200.0, 30.0, "Bundaran HI", Maneuver::ARRIVE, $coords[2])
        ];

        return new RouteAlternative(
            'route_test_export_1',
            RouteAlternative::TYPE_FASTEST,
            'Rute Tercepat Monas - HI',
            'Rute jalan protokol utama',
            2200.0,
            270.0,
            $coords,
            $elevation,
            $steps
        );
    }

    public function testExportToGpxProducesValidXml(): void
    {
        $exportService = new RouteExportService();
        $route = $this->createDummyRoute();

        $gpxXml = $exportService->exportToGpx($route);

        assert(str_starts_with($gpxXml, '<?xml version="1.0" encoding="UTF-8"?>'), "GPX harus diawali dengan deklarasi XML");
        assert(str_contains($gpxXml, '<gpx version="1.1"'), "GPX harus memuat tag gpx versi 1.1");
        assert(str_contains($gpxXml, '<trk>'), "GPX harus memuat tag <trk>");
        assert(str_contains($gpxXml, '<trkseg>'), "GPX harus memuat tag <trkseg>");
        assert(str_contains($gpxXml, '<trkpt lat="-6.1754" lon="106.8272">'), "GPX harus memuat koordinat trkpt");
        assert(str_contains($gpxXml, '<ele>12</ele>') || str_contains($gpxXml, '<ele>12.0</ele>'), "GPX harus memuat elevasi titik");
        assert(str_contains($gpxXml, '<wpt lat="-6.1754" lon="106.8272">'), "GPX harus memuat waypoint belokan");
    }

    public function testExportToGeoJsonProducesValidJson(): void
    {
        $exportService = new RouteExportService();
        $route = $this->createDummyRoute();

        $geoJsonString = $exportService->exportToGeoJson($route);
        $data = json_decode($geoJsonString, true);

        assert(json_last_error() === JSON_ERROR_NONE, "GeoJSON harus berupa format JSON valid");
        assert(($data['type'] ?? '') === 'FeatureCollection', "Root GeoJSON harus FeatureCollection");
        assert(count($data['features'] ?? []) >= 1, "GeoJSON harus memiliki setidaknya 1 feature");
        
        $lineFeature = $data['features'][0];
        assert($lineFeature['geometry']['type'] === 'LineString', "Geometri utama harus LineString");
        assert(count($lineFeature['geometry']['coordinates']) === 3, "Harus ada 3 koordinat dalam LineString");
        // Format GeoJSON adalah [longitude, latitude, elevation]
        assert($lineFeature['geometry']['coordinates'][0][0] === 106.8272, "Koordinat pertama longitude harus 106.8272");
        assert($lineFeature['geometry']['coordinates'][0][1] === -6.1754, "Koordinat pertama latitude harus -6.1754");
    }
}
