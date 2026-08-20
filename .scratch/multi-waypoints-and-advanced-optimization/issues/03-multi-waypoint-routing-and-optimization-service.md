Status: resolved
Type: task
Blocked by: 01, 02

# 03 — Multi-Waypoint Routing Engine & TSP Sequence Optimizer

**What to build:** Memperluas routing engine (OSRM & Simulator) agar mampu merangkai rute perjalanan banyak titik singgah secara berkesinambungan dan menyediakan algoritma pengurutan urutan titik singgah (TSP Heuristic) agar jarak tempuh dan konsumsi BBM paling minimal saat opsi optimasi diaktifkan.

**Blocked by:** 
- 01 — Route Calculation Request DTO & Centralized Formatter Refactoring
- 02 — Maneuver Density & Elevation Multiplier Cap Fine-Tuning

## Acceptance Criteria
- [x] Mesin routing mampu merangkai koordinat dan instruksi navigasi yang melintasi 1 hingga 5 titik perantara secara mulus (*multi-leg continuous routing*).
- [x] Layanan `WaypointOptimizerService` mampu mencari urutan permutasi titik singgah terpendek (Nearest Neighbor / 2-Opt) ketika `optimize_waypoints` bernilai `true`.
- [x] Respons kalkulasi rute menyertakan urutan titik singgah optimal (*ordered_waypoints*) dan perbandingan penghematan jarak/waktu.

## Answer
- Telah diimplementasikan `App\Services\WaypointOptimizerService` di `src/Services/WaypointOptimizerService.php`.
- `RoutingService::calculateRoutes()` dan `RouteCalculationController` kini mendukung permutasi pengurutan waypoint otomatis dan multi-leg continuous routing.
