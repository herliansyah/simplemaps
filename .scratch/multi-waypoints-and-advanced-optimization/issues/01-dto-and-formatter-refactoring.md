Status: resolved
Type: task

# 01 — Route Calculation Request DTO & Centralized Formatter Refactoring

**What to build:** Membangun Data Transfer Object (DTO) terpusat untuk membungkus seluruh parameter kalkulasi rute dan mengekstrak helper pemformatan jarak/durasi agar tidak terjadi duplikasi kode (*Data Clumps & Duplicated Code elimination*).

**Blocked by:** None — can start immediately.

## Acceptance Criteria
- [x] DTO `RouteCalculationRequest` mengenkapsulasi titik origin, destination, waypoints, mode, alleyPreference, avoidSteepSlopes, fuelType, fuelPrice, fuelRate, departureTime, dan optimizeWaypoints dengan validasi data yang andal.
- [x] Helper `Formatter` memusatkan fungsi pemformatan jarak (`formatDistance`) dan durasi (`formatDuration`) secara konsisten.
- [x] Seluruh model domain (`RouteAlternative`, `RouteStep`) telah bermigrasi menggunakan `Formatter`.

## Answer
- Telah diimplementasikan `App\Utils\Formatter` di `src/Utils/Formatter.php`.
- Telah diimplementasikan `App\DTO\RouteCalculationRequest` di `src/DTO/RouteCalculationRequest.php`.
- Duplikasi fungsi format jarak & durasi pada `RouteStep` dan `RouteAlternative` telah dihapus dan dialihkan ke `Formatter`.
