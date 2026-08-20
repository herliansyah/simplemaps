# Spesifikasi Fitur: Unified Smart Navigation Suite (v2.1)

## Ringkasan Eksekutif
Pengembangan rangkaian fitur navigasi cerdas terpadu yang melengkapi SimpleMaps:
1. **🚗 Toll Road Filter & Cost Integration**: Pemisahan rute jalan tol vs non-tol beserta kalkulasi tarif tol terpadu dengan biaya BBM.
2. **📱 Real-Time GPS Turn-by-Turn HUD Simulation**: Simulasi kokpit navigasi interaktif dengan animasi rotasi marker, kontrol kecepatan, dan instruksi belokan dinamis.
3. **📥 GPX & GeoJSON Route Exporter API**: Endpoint server untuk mengunduh rute dalam format GPX 1.1 dan GeoJSON standar.
4. **🌧️ Open-Meteo Route Weather Integration**: Prakiraan cuaca rute, suhu, kondisi hujan, dan deteksi peringatan jalan licin.

---

## 1. Arsitektur Domain & Seams

### 1.1. Toll Road & Biaya Terpadu
* **`TollRoadService`**: Mendeteksi segmen tol dari metadata polyline / tag OSM (`highway=motorway`, `toll=yes`).
* **`TollCalculationResult`**: Value object berisi panjang segmen tol (km), estimasi tarif tol Golongan 1 (Rp), dan daftar gerbang/ruas.
* **`TotalTripCost`**: Agregat gabungan `Biaya BBM + Tarif Tol`.

### 1.2. GPS Turn-by-Turn Navigation HUD
* **`NavigationHUD` (Frontend JS)**: Modul kokpit layar penuh / pop-up yang menjalankan interpolasi frame waktu riil (requestAnimationFrame) sepanjang lintasan koordinat.
* **`BearingCalculator`**: Menghitung sudut rotasi derajat ($0^\circ - 360^\circ$) agar ikon kendaraan menghadap ke arah jalan yang sedang dilalui.

### 1.3. Route Export Engine
* **`RouteExportService`**:
  * `exportToGpx(RouteAlternative $route): string` (XML GPX 1.1 dengan namespace topografis & waypoint belokan).
  * `exportToGeoJson(RouteAlternative $route): string` (GeoJSON RFC 7946 dengan metadata elevasi dan estimasi biaya).
* **Controller**: `RouteExportController` (`POST /api/routes/export/gpx` dan `POST /api/routes/export/geojson`).

### 1.4. Weather Route Intelligence
* **`WeatherProviderInterface`** & **`OpenMeteoWeatherAdapter`**: Mengambil data cuaca real-time di titik awal, titik tengah, dan titik tujuan (`temperature_2m`, `weather_code`, `precipitation`).
* **`WeatherService`**: Menganalisis kondisi cuaca dan menghasilkan rekomendasi keamanan (misal: alert jalan licin untuk pengendara motor saat hujan).

---

## 2. Rincian Tiket Kerja (Issue Breakdown)

1. **Ticket 01 (`01-toll-roads-and-integrated-cost.md`)**: Implementasi `TollRoadService`, opsi `avoid_toll_roads`, kalkulasi tarif tol Golongan 1, dan integrasi ke `RoutePlan`.
2. **Ticket 02 (`02-open-meteo-weather-integration.md`)**: Implementasi `WeatherService`, `OpenMeteoWeatherAdapter`, dan badge prakiraan cuaca rute di UI.
3. **Ticket 03 (`03-gpx-and-geojson-export-api.md`)**: Implementasi `RouteExportService` (GPX XML & GeoJSON), `RouteExportController`, dan tombol unduh di UI.
4. **Ticket 04 (`04-gps-turn-by-turn-hud-simulation.md`)**: Implementasi Modal Cockpit Navigasi GPS HUD dengan Play/Pause/Speed, rotasi marker, dan instruksi belokan dinamis.
