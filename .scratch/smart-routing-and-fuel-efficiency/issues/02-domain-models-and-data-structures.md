Status: resolved
Type: task
Blocked by: 01

# Issue 02: Domain Models and Value Objects Implementation

## Description
Mengimplementasikan class model dan value object berbasis PHP yang mencerminkan *Ubiquitous Language* pada `CONTEXT.md` dan spesifikasi fitur.

## Acceptance Criteria
1. `Coordinates`: Value object untuk Latitude dan Longitude dengan validasi rentang koordinat WGS84.
2. `ElevationProfile`: Menyimpan data profil elevasi (`ascent`, `descent`, array titik ketinggian, dan deteksi `steepSlopes`).
3. `RouteStep` & `Maneuver`: Struktur instruksi belokan turn-by-turn per segmen rute.
4. `RouteAlternative`: Model representasi rute lengkap (tipe rute, geometri polyline, jarak, estimasi durasi waktu tempuh, profil elevasi, langkah belokan, dan estimasi bahan bakar).
5. `FuelCalculationResult`: Menyimpan rincian konsumsi liter bahan bakar, pengali tanjakan, pengali stop-and-go/alley, dan total estimasi biaya dalam Rupiah.

## Dependencies
- Blocked by: 01

## Answer
- Seluruh model domain dan value object telah diimplementasikan di namespace `App\Models`:
  - `App\Models\Coordinates`
  - `App\Models\ElevationProfile`
  - `App\Models\Maneuver`
  - `App\Models\RouteStep`
  - `App\Models\FuelCalculationResult`
  - `App\Models\RouteAlternative`
- Validasi data geografis WGS84, kalkulasi kemiringan lereng, serta formatter metrik ramah pengguna telah terpasang.
