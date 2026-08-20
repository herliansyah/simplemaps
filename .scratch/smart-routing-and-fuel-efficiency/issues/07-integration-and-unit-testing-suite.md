Status: resolved
Type: task
Blocked by: 01, 02, 03, 04, 05

# Issue 07: Unit and Integration Testing Suite

## Description
Membangun test suite otomatis menggunakan PHPUnit untuk memverifikasi fungsionalitas service kalkulasi dan endpoint API rute.

## Acceptance Criteria
1. Test suite unit untuk:
   - `FuelCalculationServiceTest`: Verifikasi perhitungan konsumsi BBM, pengaruh tanjakan, penalti jalan tikus, dan biaya rupiah untuk berbagai moda.
   - `ElevationServiceTest`: Verifikasi kalkulasi tanjakan/turunan dan deteksi kemiringan curam $\ge 8\%$.
   - `RoutingSimulatorTest`: Verifikasi geometri koordinat dan pembuatan rute alternatif.
2. Test suite integrasi untuk:
   - `RouteCalculationEndpointTest`: Menguji payload JSON input terhadap response JSON output lengkap.
3. Seluruh unit & integration test berjalan lulus (*green*).

## Dependencies
- Blocked by: 01, 02, 03, 04, 05

## Answer
- Konfigurasi testing terisolasi di `.env.testing` dan `phpunit.xml`.
- Test suite unit (`CoordinatesTest`, `ElevationServiceTest`, `FuelCalculationServiceTest`, `RoutingSimulatorTest`) dan test integrasi (`RouteCalculationIntegrationTest`) telah diimplementasikan di folder `tests/`.
- Test runner mandiri `tests/run_tests.php` dijalankan dengan hasil: **10/10 passed (100% lulus)**.
