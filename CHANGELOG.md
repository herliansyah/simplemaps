# Changelog

Semua perubahan penting pada project **SimpleMaps** akan didokumentasikan di file ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/),
dan project ini mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [Belum Dirilis]

### Ditambahkan
- *(Tulis perubahan baru di sini saat pengembangan berjalan)*

## [2.1.0] - 2026-08-20

### Ditambahkan
- **Filter Preferensi Jalan Tol & Biaya Terpadu** (`TollRoadService`, `TollCalculationResult`):
  - Dukungan 3 tingkat preferensi jalan tol: Otomatis (`allow`), Harus Lewat Tol (`prefer`), dan Hindari Tol (`avoid`).
  - Deteksi otomatis ruas jalan tol, estimasi tarif tol Golongan 1 (Rp 1.100/km), serta perhitungan *Total Trip Cost* (Biaya BBM + Tarif Tol).
  - *Dynamic Toll Corridor Sub-Query Engine*: Otomatis mengarahkan rute via simpul gerbang tol terdekat jika rute standar tidak memiliki jalan tol saat opsi "Harus Lewat Tol" aktif.
- **Integrasi Cuaca Satelit Jalur Perjalanan & Safety Alerts** (`WeatherService`, `OpenMeteoWeatherAdapter`, `SyntheticWeatherAdapter`, `RouteWeatherInfo`):
  - Mengambil prakiraan cuaca real-time satelit Open-Meteo di koridor lintasan perjalanan (suhu aktual °C, curah hujan mm, dan kode cuaca standar dunia WMO).
  - *Weather Safety Alert Banner*: Peringatan dini otomatis jalan licin / bahaya *aquaplaning* untuk mobil, peringatan jas hujan & marka licin untuk motor, serta peringatan payung untuk pejalan kaki.
  - Tampilan *Weather Badge* interaktif pada setiap kartu rute di antarmuka web.
- **Ekspor Rute ke Format Berkas Standar GPX 1.1 & GeoJSON RFC 7946** (`RouteExportService`, `RouteExportController`):
  - Endpoint `POST /api/routes/export/gpx` untuk mengunduh rute berformat XML GPX 1.1 lengkap dengan track points, profil elevasi mdpl, dan waypoints belokan untuk perangkat GPS (Garmin, Strava, Komoot).
  - Endpoint `POST /api/routes/export/geojson` untuk format FeatureCollection 3D GeoJSON yang kompatibel dengan Google Earth, QGIS, ArcGIS, dan Mapbox.
  - Tombol aksi unduh instan **"📥 GPX"** dan **"📥 GeoJSON"** pada setiap kartu rute di sidebar.
- **Simulasi Navigasi GPS Turn-by-Turn HUD Real-Time & Driving Cockpit** (`public/index.html`):
  - *Floating Glassmorphism Cockpit*: Menampilkan indikator manuver belokan dinamis, nama jalan berikutnya, sisa jarak ke belokan, sisa waktu tiba (ETA), speedometer aktual (km/jam), dan altimeter ketinggian (mdpl).
  - *Dynamic Heading & Bearing Calculation*: Marker kendaraan otomatis berputar ($0^\circ - 360^\circ$) menghadap ke arah jalan yang dilalui dengan efek gelombang radar (*pulsing radar*).
  - *Smooth Camera Follow*: Kamera Leaflet otomatis mengunci posisi kendaraan dengan sudut pandang berkendara (*Driving Perspective Zoom 17*).
  - *Sinkronisasi Multi-Komponen Real-Time*: Pergerakan kendaraan otomatis menyorot & me-scroll list panduan langkah navigasi di sidebar serta menggerakkan titik aktif & tooltip pada grafik elevasi Chart.js.
  - *Sistem Kendali Ganda (Dual Playback Controls)*: Tombol Play, Pause, Stop (Reset ke titik 0), Step Prev/Next, Pengatur Kecepatan (1x, 2x, 5x, 10x), serta *Timeline Scrubber Bar* yang dapat digeser di dalam Cockpit HUD maupun di panel Sidebar.
  - *Mode Full Screen Peta Penuh*: Menyembunyikan header dan sidebar secara dinamis saat mode cockpit dibuka untuk pengalaman navigasi layar penuh imersif (*100vw x 100vh*).
- **High-Accuracy Geolocation & Reverse Geocoding API** (`GeocodingService`, `GeocodingController`):
  - Endpoint baru `GET /api/geocoding/reverse?lat=...&lng=...` untuk menerjemahkan koordinat GPS menjadi nama jalan dan kelurahan aktual secara otomatis.
  - Opsi `enableHighAccuracy: true` pada tombol *Gunakan Lokasi Saya* untuk memprioritaskan sensor GPS fisik & triangulasi Wi-Fi daripada estimasi IP ISP, lengkap dengan loading spinner visual.

### Diperbaiki
- Perbaikan kalkulasi perbandingan rute pada `RoutePlan` agar kartu *Rute Paling Hemat BBM* selalu muncul meskipun OSRM hanya mengembalikan satu rute tunggal.
- Perbaikan notice *PHP Undefined array key 0* pada `RouteExportController` dengan penerapan `Coordinates::fromArray()`.
- Perbaikan kestabilan posisi bilah pengendali HUD agar tidak terpotong oleh resolusi layar yang rendah.

## [2.0.0] - 2026-08-20

### Ditambahkan
- **Multi-Waypoint TSP Routing & Optimasi Titik Singgah Cerdas** (`WaypointOptimizerService`, `RouteCalculationRequest`):
  - Dukungan penambahan hingga 5 titik singgah (*waypoints*) dinamis per rute dengan input autocomplete mandiri.
  - Algoritma optimasi Traveling Salesperson Problem (TSP) 2-Opt untuk mengurutkan titik singgah paling efisien dan memangkas jarak tempuh.
  - Fitur *Drag-to-Reorder / Drag-and-Drop* pada marker titik singgah di peta Leaflet.
- **Integrasi Elevasi Satelit Digital Nyata (DEM)** (`ElevationService`, `OpenMeteoElevationAdapter`, `SyntheticElevationAdapter`):
  - Mengambil data topografi ketinggian permukaan tanah aktual dari Open-Meteo DEM 90m resolution API.
  - Penambahan visualisasi *High-Risk Steep Slope Warnings* (badge peringatan tanjakan/turunan ekstrem ≥ 8%).
- **Rute Khusus Pejalan Kaki (OSM Foot Router)**:
  - Adapter OSM Foot Router untuk pejalan kaki melewati trotoar, jalur pedestrian, tangga, dan gang bebas hambatan kendaraan bermotor.
- **Antarmuka Dark Mode & Tile Peta CartoDB Dark Matter**:
  - Dukungan tema Gelap / Terang (Dark / Light Mode) dengan persistensi `localStorage`.
  - Tile peta otomatis berganti ke *CartoDB Dark Matter* pada mode gelap untuk kenyamanan berkendara malam hari.
- **Sinkronisasi Interaktif 3 Arah Peta, Langkah & Grafik Elevasi**:
  - Klik titik pada grafik elevasi Chart.js akan otomatis menyorot posisi geografis pada peta Leaflet dan menyorot langkah navigasi terkait di sidebar.

### Diubah (Refactoring Arsitektur Deep Modules)
- **Penerapan Provider Seams & Adapter Pattern** (`RoutingProviderInterface`, `ElevationProviderInterface`):
  - Memisahkan implementasi vendor routing eksternal (`OsrmRoutingProvider`, `OpenRouteServiceRoutingProvider`, `SimulatorRoutingProvider`) di balik seam terisolasi.
  - Menyusutkan ukuran `RoutingService` dari 660 LOC menjadi ~140 LOC murni sebagai *Orchestrator*.
- **Domain Aggregate Root `RoutePlan` & Value Object `RouteComparison`**:
  - Memindahkan logika bisnis perbandingan penghematan bahan bakar, durasi tempuh, dan analisis komparatif rute ke dalam domain aggregate (menerapkan prinsip *Skinny Controller, Fat Domain Model*).

## [1.0.0] - 2026-08-20

### Ditambahkan
- **Mesin routing hybrid berlapis 3-tier** (ADR-0002):
  - Tier 1: OpenRouteService API saat `OPENROUTESERVICE_API_KEY` terkonfigurasi
  - Tier 2: OSRM (Open Source Routing Machine) publik sebagai default gratis tanpa API key
  - Tier 3: `RoutingSimulator` internal sebagai fallback offline
- **Dukungan multi-moda transportasi**: `car`, `motorcycle`, `foot` dengan kalibrasi kecepatan dan konsumsi per moda
- **Tiga alternatif rute per kalkulasi**: Rute Tercepat, Rute Paling Hemat BBM, dan Rute Alternatif Jalan Tikus, lengkap dengan ringkasan perbandingan (selisih waktu & penghematan Rupiah)
- **Preferensi jalan tikus (alley)**: `avoid`, `allow`, `prefer`
- **Analisis profil elevasi**: total tanjakan (*ascent*), turunan (*descent*), dan deteksi tanjakan curam (≥ 8%) beserta filter `avoid_steep_slopes`
- **Model perhitungan konsumsi BBM multi-faktor** (`FuelCalculationService`): jarak, elevasi (+4% per 100 m tanjakan), tanjakan curam (+5% per titik), stop-and-go jalan tikus, dan penalti kemacetan, dengan output estimasi liter & biaya Rupiah
- **Analisis kemacetan berbasis waktu** (`TrafficService`): `morning_rush`, `evening_rush`, `off_peak`, `midday`, waktu kustom `HH:MM` — menyesuaikan durasi tempuh dan penalti idling BBM
- **Navigasi turn-by-turn** dengan instruksi belokan berbahasa Indonesia
- **Geocoding autocomplete** via OpenStreetMap Nominatim (prioritas Indonesia) dengan fallback landmark populer offline
- **Antarmuka web** dengan Leaflet.js, Tailwind CSS, Chart.js (grafik elevasi), dan Font Awesome
- **Micro HTTP router & JSON response helper** (`src/Utils/`) tanpa framework
- **Endpoint API**:
  - `GET /api/health` — status kesehatan aplikasi
  - `GET /api/geocoding/search?q=...` — pencarian lokasi
  - `POST /api/routes/calculate` — kalkulasi rute & estimasi BBM
- **Konfigurasi berbasis `.env`** (nama aplikasi, harga BBM default, efisiensi kendaraan default, API key)
- **Suite pengujian**: PHPUnit (Unit & Integration) plus test runner mandiri `tests/run_tests.php`
- **Dokumentasi**: README, glosarium domain (CONTEXT.md), dan Architecture Decision Records (ADR)

[Belum Dirilis]: https://github.com/username/simplemaps/compare/v2.1.0...HEAD
[2.1.0]: https://github.com/username/simplemaps/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/username/simplemaps/compare/v1.0.0...v2.0.0
[1.0.0]: https://github.com/username/simplemaps/releases/tag/v1.0.0
