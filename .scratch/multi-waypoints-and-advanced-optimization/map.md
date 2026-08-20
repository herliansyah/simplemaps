# Map: Multi-Waypoint Routing, Traffic Formalization & Codebase DTO Architecture

Feature effort for Multi-Waypoint management, TSP route optimization, interactive inspection, and codebase refactoring.

## Notes

- Domain Glossary: `CONTEXT.md`
- Architecture Decision Records: `docs/adr/0001-...` & `docs/adr/0002-...`
- Spec: `.scratch/multi-waypoints-and-advanced-optimization/spec.md`

## Decisions-so-far

- **2026-08-20**: Hasil code review dua sumbu (Standards & Spec) disintesis ke dalam spesifikasi fitur tahap 2.
- **2026-08-20**: Fitur backend mencakup: Form multi-waypoint di UI, Algoritma optimasi urutan titik singgah (TSP), Refaktor `RouteCalculationRequest` DTO & `Formatter` helper, serta penyelarasan formula kepadatan manuver BBM.
- **2026-08-20**: Implementasi *Bi-directional Interactive Inspection*: Menghubungkan secara sinkron interaksi klik pada panduan langkah navigasi (Turn-by-Turn Steps), penunjuk titik berdenyut di peta Leaflet (Pulsing Target Marker), dan titik ketinggian pada grafik profil elevasi Chart.js.

## Fog & Open Questions

- None.
