Status: resolved
Type: task
Blocked by: 01, 02

# Issue 03: Elevation and Fuel Calculation Services

## Description
Mengembangkan service layer murni (*Pure Service*) untuk kalkulasi elevasi dan estimasi konsumsi bahan bakar sesuai formula ADR-0001.

## Acceptance Criteria
1. `ElevationService`:
   - Menghitung total `ascent` (kenaikan) dan `descent` (penurunan) dari serangkaian koordinat 3D (lat, lng, elevasi).
   - Menghitung kemiringan lereng (*slope gradient*) per segmen rute.
   - Mengidentifikasi segmen tanjakan terjal (*SteepSlope* $\ge 8\%$).
2. `FuelCalculationService`:
   - Menerapkan formula konsumsi BBM multi-faktor:
     $$\text{FuelConsumption (L)} = \left(\frac{\text{Distance (km)}}{\text{BaseFuelRate}}\right) \times (1 + \text{ElevationMultiplier}) \times (1 + \text{StopAndGoPenalty})$$
   - Menghitung `FuelCostEstimation` dalam Rupiah berdasarkan harga bahan bakar yang dipilih.
   - Menangani kasus moda `Foot` (konsumsi 0 liter dan biaya Rp 0).

## Dependencies
- Blocked by: 01, 02

## Answer
- `App\Utils\GeoMath` mengelola kalkulasi jarak geodesik Haversine dan sudut kompas (*bearing*).
- `App\Services\ElevationService` mengkalkulasi tanjakan/turunan, kemiringan lereng, mendeteksi tanjakan curam $\ge 8\%$, serta menyediakan generator profil elevasi sintetis.
- `App\Services\FuelCalculationService` mengimplementasikan formula konsumsi BBM multi-faktor lengkap dengan penalti elevasi, penalti stop-and-go jalan tikus, dan konversi biaya Rupiah.
