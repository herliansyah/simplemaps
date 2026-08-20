# Map: Smart Routing and Fuel Efficiency Estimation

Feature effort for SimpleMaps intelligent routing and fuel calculation system.

## Notes

- Domain Glossary: `CONTEXT.md`
- Architecture Decision Records: 
  - `docs/adr/0001-routing-engine-and-fuel-efficiency-model.md`
  - `docs/adr/0002-hybrid-routing-architecture-osrm-and-openrouteservice.md`
- Spec: `.scratch/smart-routing-and-fuel-efficiency/spec.md`

## Decisions-so-far

- **2026-08-19**: Spesifikasi disetujui dengan testing seam pada endpoint HTTP controller dan service calculation layer.
- **2026-08-19**: Tiket implementasi dipecah menjadi 7 tahap berurutan (01 s.d. 07).
- **2026-08-19**: [Issue 01 (Scaffolding & Config)](file:///D:/laragon60/www/simplemaps/.scratch/smart-routing-and-fuel-efficiency/issues/01-project-scaffolding-and-configuration.md) — **Resolved**
- **2026-08-19**: [Issue 02 (Domain Models)](file:///D:/laragon60/www/simplemaps/.scratch/smart-routing-and-fuel-efficiency/issues/02-domain-models-and-data-structures.md) — **Resolved**
- **2026-08-19**: [Issue 03 (Elevation & Fuel Services)](file:///D:/laragon60/www/simplemaps/.scratch/smart-routing-and-fuel-efficiency/issues/03-elevation-and-fuel-calculation-services.md) — **Resolved**
- **2026-08-19**: [Issue 04 (Routing Service & Simulator)](file:///D:/laragon60/www/simplemaps/.scratch/smart-routing-and-fuel-efficiency/issues/04-routing-service-and-simulator-fallback.md) — **Resolved**
- **2026-08-19**: [Issue 05 (API Controllers)](file:///D:/laragon60/www/simplemaps/.scratch/smart-routing-and-fuel-efficiency/issues/05-api-controller-and-endpoint-handling.md) — **Resolved**
- **2026-08-19**: [Issue 06 (Interactive Web Interface)](file:///D:/laragon60/www/simplemaps/.scratch/smart-routing-and-fuel-efficiency/issues/06-interactive-web-interface-and-visualization.md) — **Resolved**
- **2026-08-19**: [Issue 07 (Testing Suite)](file:///D:/laragon60/www/simplemaps/.scratch/smart-routing-and-fuel-efficiency/issues/07-integration-and-unit-testing-suite.md) — **Resolved (10/10 tests passed)**
- **2026-08-19**: Pemasangan OSRM Road Network Engine default bebas API key dengan failover hybrid (ADR-0002).

## Follow-up & Future Considerations (Catatan Tindak Lanjut Masa Depan)

1. **Perbandingan OSRM vs OpenRouteService (ORS)**:
   - *OSRM (Aktif)*: 100% gratis, tanpa API Key, tanpa kuota ketat, respon super cepat (C++), sangat cocok untuk pengujian lokal & rute umum.
   - *ORS*: Membutuhkan API Key terdaftar, memiliki limit harian (2.000 req/hari), namun menyertakan data elevasi satelit SRTM dan filter `avoid_features` yang kaya (jalan tol, feri, dll.).
2. **Item Tindak Lanjut Teknis**:
   - [ ] Implementasi caching rute (Redis / SQLite) untuk mereduksi request ke internet.
   - [ ] Opsi saklar di UI untuk beralih manual antara mode "OSRM (Cepat/Gratis)" vs "OpenRouteService (Satelit Elevasi)".
   - [ ] Opsi menghindari jalan tol (*Avoid Tollways*) saat menggunakan mobil.
   - [ ] Kemungkinan membuat container OSRM self-hosted lokal jika dibutuhkan offline penuh.

## Frontier

- Milestone 1 selesai dan terdokumentasi penuh.
