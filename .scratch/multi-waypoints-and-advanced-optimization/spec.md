Status: ready-for-agent

# Spec: Multi-Waypoint Routing, Traffic Formalization & Codebase DTO Architecture

## Problem Statement

Pengguna aplikasi navigasi sering kali memiliki kebutuhan perjalanan yang lebih kompleks daripada sekadar perjalanan satu titik asal ke satu titik tujuan (*point-to-point*):
1. Pengguna (pengendara mobil, motor, kurir pengiriman barang, atau wisatawan) sering perlu singgah di beberapa titik perantara (*Multi-Waypoints*) dalam satu rangkaian perjalanan, namun saat ini antarmuka pengguna belum menyediakan fasilitas untuk menambah, menghapus, atau mengatur urutan titik singgah tersebut secara visual di peta.
2. Pengguna membutuhkan pengurutan rute cerdas (*Waypoint Optimization / Traveling Salesperson*) agar urutan kunjungan titik singgah secara otomatis diatur paling hemat bahan bakar dan paling efisien dari segi waktu.
3. Arsitektur backend saat ini mengalami *Data Clumps* di mana 10+ parameter kalkulasi rute dioper berulang-ulang tanpa pembungkus Data Transfer Object (DTO), serta duplikasi logika pemformatan waktu/jarak di beberapa model domain.
4. Fitur pemodelan kemacetan jam sibuk (*Time-of-day traffic*) yang telah dikembangkan membutuhkan standardisasi formal dalam spesifikasi sistem agar selaras dengan metrik penalti kepadatan manuver belokan (*maneuver density*).

## Solution

SimpleMaps menghadirkan peningkatan fitur navigasi rute multi-titik dan penguatan arsitektur yang:
1. Menyediakan antarmuka manajemen titik singgah (*Multi-Waypoint UI*) yang memungkinkan pengguna menambah titik singgah (hingga 5 waypoint), menghapus titik, memindahkan urutan (*drag / reorder*), serta menambahkan titik langsung melalui klik interaktif pada peta.
2. Menyediakan algoritma optimasi urutan perhentian (*Waypoint Optimizer / TSP*) untuk mencari permutasi rute paling hemat BBM dan jarak tempuh terpendek.
3. Merefaktor parameter kalkulasi rute menggunakan `RouteCalculationRequest` DTO terpusat dan memusatkan helper pemformatan ke dalam utilitas `Formatter`.
4. Mengintegrasikan kepadatan manuver per kilometer (*maneuver frequency*) ke dalam formula penalti *Stop-and-Go* dan menyinkronkan batas maksimal penalti elevasi menjadi tepat +40% sesuai ADR-0001.
5. Memformalkan spesifikasi modul simulasi kemacetan berbasis waktu (*TrafficService*) lengkap dengan penalti konsumsi bahan bakar saat mesin dalam kondisi *idling* di tengah kemacetan.

## User Stories

1. As a road trip traveler, I want to add multiple intermediate waypoints between my origin and destination, so that I can plan a multi-stop journey in a single view.
2. As a driver, I want to remove or reorder intermediate waypoints in the sidebar, so that I can easily adjust my travel itinerary.
3. As a user, I want to click on the map to add a waypoint directly, so that I do not need to manually search for address keywords if I see the location visually.
4. As a courier or multi-stop driver, I want an "Optimize Waypoints" toggle, so that the system automatically sorts my intermediate stops in the most fuel-efficient and shortest sequence.
5. As a driver, I want the route comparison to calculate total distance, travel time, and fuel cost across all waypoint legs combined, so that I get an accurate total budget estimation for the whole trip.
6. As a user, I want visual markers with sequential numbers (Origin, 1, 2, 3, Destination) rendered on the map, so that I can easily identify the sequence of my stops.
7. As a motorcycle rider in rush hour, I want the system to calculate traffic delays and alley shortcuts across multi-waypoint routes, so that I can avoid congestion across the entire journey.
8. As a car driver, I want maneuver density (turns per km) to be factored into fuel consumption, so that routes with frequent zigzagging turns reflect accurate stop-and-go fuel penalties.
9. As a developer, I want a clean `RouteCalculationRequest` DTO, so that adding new routing preferences in the future does not cause shotgun surgery across service methods.
10. As a developer, I want centralized `Formatter` helpers for distance and duration, so that string representations are consistent across all models and views without code duplication.
11. As an API consumer, I want the calculate endpoint to accept and validate a list of waypoints seamlessly, so that external integrations can submit multi-stop deliveries easily.
12. As a user, I want the elevation profile chart to display continuous elevation terrain across all waypoint legs from origin to final destination, so that I can see the complete elevation contour.
13. As a driver or route planner, I want to click on a turn-by-turn instruction or an elevation graph point to highlight the exact coordinate on the map and see its corresponding elevation/step details synchronously, so that I can inspect challenging road segments precisely.

## Implementation Decisions

1. **Multi-Waypoint UI & Interaction**:
   - Sidebar UI diperkaya dengan container dinamis daftar titik perantara (*Waypoints list*).
   - Tombol "+ Tambah Titik Singgah" (maksimal 5 waypoint per rute).
   - Setiap baris waypoint memiliki tombol hapus (ikon tempat sampah) dan input autocomplete geocoding terpisah.
   - Marker Leaflet di peta menampilkan ikon bernomor urut: Hijau (Start), Biru/Kuning (1, 2, 3...), Merah (Finish).
2. **Algoritma Optimasi Rute (Waypoint Optimizer / TSP)**:
   - Jika opsi `optimize_waypoints` aktif, backend mengevaluasi permutasi titik singgah menggunakan pendekatan *Nearest Neighbor / 2-Opt Heuristic* untuk meminimalkan total konsumsi bensin dan jarak tempuh.
3. **Refactoring Data Transfer Object & Formatter**:
   - Class `App\DTO\RouteCalculationRequest`: Mengenkapsulasi parameter `origin`, `destination`, `waypoints`, `mode`, `alleyPreference`, `avoidSteepSlopes`, `fuelType`, `fuelPrice`, `fuelRate`, `departureTime`, dan `optimizeWaypoints`.
   - Class `App\Utils\Formatter`: Memusatkan fungsi `formatDistance(float $meters)` dan `formatDuration(float $seconds)` untuk menggantikan duplikasi di model `RouteAlternative` dan `RouteStep`.
4. **Penyempurnaan Formula Bahan Bakar (ADR-0001)**:
   - Integrasi kepadatan manuver: Menghitung jumlah langkah instruksi dibagi total kilometer ($\text{ManeuverDensity} = \frac{\text{StepsCount}}{\text{DistanceKm}}$). Jika kepadatan $> 2.0\text{ belokan/km}$, penalti bertambah proporsional.
   - Penyelarasan batas `ElevationMultiplier` menjadi maksimal $+40\%$ ($0.40$).
5. **Bi-directional Interactive Route Inspection**:
   - Klik pada daftar langkah navigasi (Turn-by-turn steps) mem-pan peta ke koordinat belokan dengan *Pulsing Target Marker* dan mengaktifkan titik koordinat/elevasi terkait pada grafik Chart.js.
   - Klik pada titik grafik Chart.js memindahkan marker target pada peta dan melakukan auto-scroll serta penyorotan aktif pada instruksi navigasi terdekat di sidebar.

## Testing Decisions

1. **Good Test Definition**:
   - Pengujian memverifikasi bahwa pengiriman multi-waypoint menghasilkan rute bersambung (*multi-leg polyline*) yang valid, urutan titik singgah teroptimasi saat opsi diaktifkan, dan kalkulasi total biaya BBM akurat.
2. **Target Modul Pengujian**:
   - **`WaypointOptimizationTest`**: Menguji algoritma permutasi urutan titik singgah dan perbandingan jarak teroptimasi vs tidak teroptimasi.
   - **`RouteCalculationRequestDtoTest`**: Menguji validasi dan integritas data pada DTO.
   - **`FormatterTest`**: Menguji konsistensi pemformatan jarak (meter/km) dan durasi (detik/menit/jam).
   - **`MultiWaypointRouteCalculationIntegrationTest`**: Menguji endpoint API `POST /api/routes/calculate` dengan payload memuat 2–3 waypoints.
3. **Prior Art**:
   - Mengikuti pola test suite unit & integrasi pada `tests/Unit/` dan `tests/Integration/`.

## Out of Scope

1. Algoritma optimasi skala logistik armada ribuan kendaraan (*Vehicle Routing Problem with Time Windows / VRP-TW*).
2. Penentuan batas waktu jeda durasi singgah di setiap waypoint (*dwell time / parking duration*).
3. Integrasi pemesanan tiket jalan tol otomatis.

## Further Notes

- Standar penamaan kode tetap mengikuti bahasa Inggris murni, dokumentasi/komentar dalam bahasa Indonesia, dan terminologi merujuk pada `CONTEXT.md`.
