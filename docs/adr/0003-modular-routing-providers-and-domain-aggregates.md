# ADR 0003: Modular Routing Providers Seam dan Domain Aggregate RoutePlan

## Status
Diterima (Accepted) — 2026-08-20

## Konteks
Sebelum refaktor ini:
1. `RoutingService` berukuran 660 baris kode dan bertindak sebagai *God Coordinator*. Di dalamnya tercampur aduk implementasi cURL langsung ke 3 endpoint eksternal (OSRM, OpenRouteService, OSM Foot Router), parsing GeoJSON spesifik tiap vendor, penanganan fallback, dan post-processing.
2. `ElevationService` mencampuradukkan analisis geometri lereng/tanjakan dengan cURL ke Open-Meteo DEM API.
3. `RouteCalculationController` menampung logika perbandingan bisnis penghematan BBM (`generateComparisonSummary`).

Hal ini menyebabkan friksi arsitektur: modul dangkal (*shallow modules*), kebocoran batas domain (*leaky boundaries*), dan kesulitan dalam melakukan pengujian unit murni tanpa mock cURL.

## Keputusan Arsitektur

1. **Routing Provider Seam (`RoutingProviderInterface`)**:
   * Memisahkan seluruh I/O dan payload vendor perutean ke dalam adapter mandiri di `src/Providers/`:
     - `OpenRouteServiceRoutingProvider`
     - `OsrmRoutingProvider`
     - `SimulatorRoutingProvider`
   * `RoutingService` ditransformasikan menjadi **Deep Orchestrator** (~140 LOC) yang mengeksekusi *Composite Fallback Chain* dan optimasi rute TSP.

2. **Elevation Provider Seam (`ElevationProviderInterface`)**:
   * Memisahkan I/O ke dalam `OpenMeteoElevationAdapter` dan `SyntheticElevationAdapter`.
   * `ElevationService` 100% fokus pada analisis domain murni (`analyze()` tanjakan/turunan dan `enrich()`).

3. **RoutePlan Domain Aggregate Root**:
   * Memperkenalkan model `RoutePlan` dan `RouteComparison` di `src/Models/`.
   * Logika perbandingan penghematan BBM (liter dan Rupiah) serta penentuan rute rekomendasi terkonsentrasi di dalam agregat `RoutePlan`.
   * `RouteCalculationController` disederhanakan menjadi *skinny controller*.

## Konsekuensi & Keuntungan (Benefits)

* **Locality & High Cohesion**: Detail format vendor terisolasi di masing-masing adapter; logika bisnis perbandingan rute terkurung di domain.
* **Architectural Leverage**: Menambah engine routing baru (misal: Google Maps, Valhalla, GraphHopper) cukup menambah 1 file adapter tanpa menyentuh `RoutingService`.
* **High Testability**: Pengujian unit pada seluruh service dan aggregate dapat dilakukan 100% offline dan deterministik.
* **The Deletion Test**: Mengganti atau menghapus salah satu vendor tidak menyisakan dependensi tersebar di file lain.
