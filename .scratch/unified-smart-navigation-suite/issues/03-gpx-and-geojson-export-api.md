# Issue 03: GPX & GeoJSON Route Exporter API

## Deskripsi
Implementasi backend exporter dan endpoint API untuk mengunduh rute dalam format standar GPX 1.1 (untuk perangkat GPS Garmin/Strava/Komoot) dan GeoJSON RFC 7946.

## Kriteria Penerimaan (Acceptance Criteria)
1. `RouteExportService`:
   - Method `exportToGpx(array $routeData): string` yang merender XML GPX 1.1 valid dengan track, track points (`lat`, `lon`, `ele`), dan waypoints instruksi belokan.
   - Method `exportToGeoJson(array $routeData): string` yang merender FeatureCollection GeoJSON dengan geometri LineString, metadata elevasi, dan rincian biaya.
2. `RouteExportController` menyediakan endpoint `POST /api/routes/export/gpx` dan `POST /api/routes/export/geojson`.
3. Tombol unduh "Ekspor GPX" dan "Ekspor GeoJSON" tersedia pada setiap kartu rute di UI.
4. Unit test `RouteExportServiceTest` lulus 100%.
