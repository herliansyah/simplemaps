Status: resolved
Type: task
Blocked by: 01, 02, 03, 04

# Issue 05: API Controllers and Endpoints

## Description
Membangun endpoint API RESTful berbasis JSON untuk melayani perhitungan rute, estimasi bahan bakar, serta pencarian lokasi geocoding.

## Acceptance Criteria
1. Endpoint `POST /api/routes/calculate`:
   - Menerima payload JSON: `origin`, `destination`, `waypoints`, `mode`, `alley_preference`, `avoid_steep_slopes`, `fuel_type`, `fuel_price`, `base_fuel_rate`.
   - Mengembalikan response JSON terstruktur berisi daftar rute alternatif (`FastestRoute`, `FuelEfficientRoute`, `AlleyAlternativeRoute`), metrik elevasi, estimasi konsumsi bahan bakar, dan langkah instruksi.
2. Endpoint `GET /api/geocoding/search`:
   - Menerima query string `q` dan mengembalikan daftar saran lokasi (nama tempat, latitude, longitude) via Nominatim OSM atau simulasi lokal.
3. Validasi input request yang kuat dan pesan error terstandarisasi.

## Dependencies
- Blocked by: 01, 02, 03, 04

## Answer
- `App\Services\GeocodingService` & `App\Controllers\GeocodingController` mengelola endpoint pencarian alamat autocomplete `GET /api/geocoding/search`.
- `App\Controllers\RouteCalculationController` mengelola endpoint kalkulasi rute cerdas `POST /api/routes/calculate` dengan validasi WGS84, kalkulasi alternatif, dan summary perbandingan penghematan bensin.
- Router pada `public/index.php` telah mengikat kedua endpoint tersebut.
