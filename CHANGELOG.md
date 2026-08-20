# Changelog

Semua perubahan penting pada project **SimpleMaps** akan didokumentasikan di file ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/),
dan project ini mengikuti [Semantic Versioning](https://semver.org/lang/id/).

## [Belum Dirilis]

### Ditambahkan

- *(Tulis perubahan baru di sini saat pengembangan berjalan)*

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

[Belum Dirilis]: https://github.com/username/simplemaps/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/username/simplemaps/releases/tag/v1.0.0
