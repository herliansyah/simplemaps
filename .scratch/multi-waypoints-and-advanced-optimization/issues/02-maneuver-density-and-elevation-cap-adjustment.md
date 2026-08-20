Status: resolved
Type: task
Blocked by: 01

# 02 — Maneuver Density & Elevation Multiplier Cap Fine-Tuning

**What to build:** Memperhalus formula konsumsi bahan bakar dengan memasukkan penalti kepadatan manuver per kilometer (belokan tajam/sering) dan menyelaraskan batas atas pengali elevasi menjadi tepat +40% sesuai ADR-0001.

**Blocked by:** 01 — Route Calculation Request DTO & Centralized Formatter Refactoring

## Acceptance Criteria
- [x] Formula kalkulasi bahan bakar memperhitungkan frekuensi belokan per kilometer (`stepsCount / distanceKm`) ke dalam penalti *Stop-and-Go*.
- [x] Batas maksimal pengali elevasi (`ElevationMultiplier`) diselaraskan menjadi tepat $+40\%$ ($0.40$).
- [x] Unit test formula BBM memvalidasi pengaruh penalti rute berbelok-belok padat vs rute lurus.

## Answer
- `FuelCalculationService` kini menghitung `maneuverPenalty` berdasarkan rasio belokan per kilometer (`stepsCount / distanceKm`).
- Batas atas `ElevationMultiplier` telah diubah dari `0.50` menjadi `0.40` (+40%) konsisten dengan ADR-0001 dan `CONTEXT.md`.
