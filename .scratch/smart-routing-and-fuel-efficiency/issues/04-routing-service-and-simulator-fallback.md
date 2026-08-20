Status: resolved
Type: task
Blocked by: 01, 02, 03

# Issue 04: Routing Service and Simulator Fallback Engine

## Description
Mengimplementasikan `RoutingService` yang bertugas berinteraksi dengan API eksternal (OpenRouteService) dan menyediakan mesin simulasi rute mandiri (*Simulator Fallback Engine*) untuk eksekusi tanpa API key.

## Acceptance Criteria
1. `RoutingService`:
   - Mampu menerima titik `Origin`, `Destination`, daftar `Waypoint`, moda transportasi (`car`, `motorcycle`, `foot`), serta preferensi (`AvoidAlley`, `PreferAlley`, `AvoidSteepSlopes`).
   - Melakukan request ke OpenRouteService API jika API key dikonfigurasi.
   - Melakukan fallback otomatis ke internal `RoutingSimulator` jika API key kosong atau request gagal.
2. `RoutingSimulator`:
   - Menghasilkan rute alternatif yang realistis (`FastestRoute`, `FuelEfficientRoute`, `AlleyAlternativeRoute`).
   - Menghasilkan koordinat perantara geometri lintasan dan profil elevasi sintetis berbasis kontur matematis realistis.
   - Menghasilkan daftar langkah navigasi (*RouteStep*).

## Dependencies
- Blocked by: 01, 02, 03

## Answer
- `App\Services\RoutingSimulator` telah diimplementasikan dengan kalkulasi kurvatur jalan, pemodelan kecepatan per moda, serta pembuatan 3 varian rute alternatif beserta instruksi langkah belokan lengkap.
- `App\Services\RoutingService` mengintegrasikan OpenRouteService Directions GeoJSON API dengan fallback otomatis ke `RoutingSimulator` ketika API key kosong atau request timeout/gagal.
