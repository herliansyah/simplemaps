Status: ready-for-agent

# Spec: SimpleMaps Smart Routing, Alley Preferences & Fuel Efficiency Estimation

## Problem Statement

Pengguna kendaraan bermotor (mobil dan motor) maupun pejalan kaki sering menghadapi kendala saat merencanakan perjalanan:
1. Navigasi konvensional hanya fokus pada rute tercepat (*FastestRoute*) tanpa mempertimbangkan efisiensi bahan bakar (*FuelEfficientRoute*), yang sering kali mengarahkan kendaraan melewati tanjakan terjal atau kemacetan *stop-and-go* yang boros bensin.
2. Pengendara motor sering kali membutuhkan opsi jalan tikus/gang sempit (*Alley*) untuk memotong jarak dan menghindari kemacetan, namun pengendara mobil justru perlu menghindari gang sempit (*AvoidAlley*) agar tidak terjebak di jalan yang tidak muat dilewati.
3. Kendaraan dengan muatan berat atau pengendara yang ingin menghemat bahan bakar serta menjaga keawetan mesin membutuhkan informasi profil elevasi (*ElevationProfile*) serta kemampuan untuk menghindari tanjakan curam (*AvoidSteepSlopes*).
4. Tidak tersedianya estimasi biaya bahan bakar (*FuelCostEstimation*) berbasis rupiah secara langsung yang memperhitungkan jenis BBM dan kontur jalan sebelum perjalanan dimulai.

## Solution

SimpleMaps menghadirkan sistem navigasi dan perbandingan rute cerdas multi-moda berbasis web PHP yang:
1. Menyediakan perbandingan berdampingan (*side-by-side comparison*) antara rute tercepat (*FastestRoute*), rute paling hemat bahan bakar (*FuelEfficientRoute*), dan rute alternatif jalan pintas (*AlleyAlternativeRoute*).
2. Mendukung pemilihan moda transportasi (*Transport Mode*): `Car`, `Motorcycle`, dan `Foot` dengan parameter konsumsi dan kelayakan rute yang spesifik.
3. Memberikan fleksibilitas preferensi jalan tikus (*Route Preferences*): `AvoidAlley`, `AllowAlley`, dan `PreferAlley`.
4. Menyediakan analisis profil elevasi (*ElevationProfile*) lengkap dengan total tanjakan (*Ascent*), total turunan (*Descent*), deteksi kemiringan curam (*SteepSlope*), dan filter *AvoidSteepSlopes*.
5. Menghitung estimasi konsumsi liter BBM dan biaya (*FuelCostEstimation*) berdasarkan model multi-faktor (jarak, rasio konsumsi dasar `BaseFuelRate`, faktor elevasi `ElevationMultiplier`, faktor *Stop-and-Go*, serta harga per liter BBM).
6. Menyediakan antarmuka peta interaktif berbasis Leaflet dengan visualisasi rute, langkah instruksi belokan (*RouteStep* / *Maneuver*), dan pencarian titik lokasi (*Origin*, *Destination*, *Waypoint*).

## User Stories

1. As a car driver, I want to search for directions from my current origin to a destination, so that I can view available driving paths.
2. As a car driver, I want to compare the fastest route and the fuel-efficient route side-by-side, so that I can decide whether saving travel time or saving fuel cost is more important for my trip.
3. As a car driver, I want the system to automatically avoid narrow alleys (AvoidAlley) by default, so that my car does not get stuck in impassable residential streets.
4. As a motorcycle rider, I want to enable alley preference (PreferAlley), so that I can take shortcuts through neighborhood streets and avoid heavy traffic jams on main roads.
5. As a motorcycle rider, I want to see route options tailored for two-wheeled vehicles, so that estimated travel times and fuel consumption reflect motorcycle characteristics.
6. As a pedestrian, I want to choose the walking mode (Foot), so that I get safe pedestrian routes that utilize footpaths, stairs, and walkways while ignoring vehicle one-way restrictions.
7. As a pedestrian, I want fuel consumption calculations to be hidden or zeroed out, so that the interface remains clean and relevant for non-motorized journeys.
8. As a driver carrying heavy loads, I want to activate the steep slope avoidance filter (AvoidSteepSlopes), so that the navigation avoids hills with a gradient of 8% or higher.
9. As a user, I want to inspect the elevation profile (ElevationProfile) showing total ascent and descent in meters, so that I understand the terrain difficulty before driving or walking.
10. As a vehicle owner, I want to select my vehicle fuel type (such as Pertalite, Pertamax, or Solar) with corresponding price per liter, so that the fuel cost estimation accurately calculates total monetary expense in Rupiah.
11. As a vehicle owner, I want to customize the base fuel efficiency rate (BaseFuelRate in km/L), so that the calculation matches my specific vehicle model and engine health.
12. As a user, I want to see detailed turn-by-turn navigation instructions (RouteStep), so that I know exactly where and when to execute maneuvers (turn left, turn right, go straight, U-turn).
13. As a user, I want to add intermediate waypoints (Waypoint) between origin and destination, so that I can plan multi-stop road trips efficiently.
14. As a user, I want to click directly on the interactive map to pick origin, destination, and waypoints, so that I do not have to type full address strings if I know the physical spot.
15. As a user, I want autocomplete search for locations using geocoding, so that I can quickly find addresses, places, and landmarks by keyword.
16. As a user, I want to view a visual elevation chart and route polylines on the map with distinctive colors for each route alternative, so that I can easily differentiate between the fastest and greenest routes.
17. As a developer or local tester, I want a built-in routing simulator fallback when external routing API keys are not yet configured, so that the application is immediately testable and functional in a local development environment.
18. As an API client, I want clean JSON endpoints for route calculation and fuel estimation, so that the backend can be integrated into web or mobile interfaces smoothly.

## Implementation Decisions

1. **Routing Architecture & Service Layer**:
   - Backend PHP terstruktur dengan arsitektur berorientasi objek (*Clean OOP*):
     - `RoutingService`: Mengelola permintaan rute, berinteraksi dengan API eksternal (OpenRouteService) dan fallback simulator internal.
     - `ElevationService`: Menghitung metrik elevasi, mendeteksi kemiringan jalan curam (*SteepSlope* $\ge 8\%$), serta menghitung total *Ascent* dan *Descent*.
     - `FuelCalculationService`: Menghitung konsumsi liter dan estimasi biaya rupiah berdasarkan formula multi-faktor terstandarisasi.
     - `GeocodingService`: Menangani pencarian alamat dan konversi koordinat (Nominatim OSM).
2. **Formula Konsumsi Bahan Bakar (ADR-0001)**:
   - Formula: $\text{FuelConsumption (L)} = \left(\frac{\text{Distance (km)}}{\text{BaseFuelRate}}\right) \times (1 + \text{ElevationMultiplier}) \times (1 + \text{StopAndGoPenalty})$
   - `ElevationMultiplier` bertambah proporsional terhadap total *Ascent* dan keberadaan *SteepSlope*.
   - `StopAndGoPenalty` memperhitungkan proporsi segmen *Alley* dan kepadatan manuver per kilometer.
   - `FuelCostEstimation` = $\text{FuelConsumption (L)} \times \text{FuelPricePerLiter (Rp)}$.
3. **Penyediaan Rute & Fallback Simulator**:
   - Provider utama menggunakan OpenRouteService API (mendukung profil `driving-car`, `cycling-regular`/`driving-hgv`, `foot-walking`, serta opsi `avoid_features`).
   - Fallback Simulator mandiri di PHP menghasilkan rute koordinat perantara, polylines sintetis, perhitungan jarak Haversine, dan profil elevasi ketika kunci API eksternal tidak tersedia.
4. **Antarmuka Web**:
   - Halaman navigasi responsif dengan Leaflet.js, OpenStreetMap tiles, panel kontrol rute (pilihan moda, opsi *AvoidAlley*, *AvoidSteepSlopes*, pilihan BBM), panel kartu perbandingan rute, dan grafik elevasi.

## Testing Decisions

1. **Good Test Definition**:
   - Pengujian fokus pada verifikasi perilaku eksternal (*external behavior*) dari API dan Service Layer, bukan detail implementasi internal.
   - Setiap pengujian memastikan kontrak input koordinat/parameter menghasilkan output rute, estimasi BBM, dan data elevasi yang valid, konsisten, dan tahan terhadap data ekstrem/salah.
2. **Target Modul Pengujian**:
   - **`FuelCalculationServiceTest`**: Menguji akurasi formula konsumsi bahan bakar untuk berbagai moda, variasi *BaseFuelRate*, pengaruh tanjakan, penalti jalan tikus, dan biaya Rupiah.
   - **`ElevationServiceTest`**: Menguji kalkulasi *Ascent*, *Descent*, deteksi *SteepSlope*, dan validasi struktur data profil elevasi.
   - **`RoutingServiceTest`**: Menguji integrasi pembuatan rute, parsing respons provider eksternal, dan fungsionalitas *fallback simulator*.
   - **`RouteCalculationControllerTest`**: Pengujian integrasi pada level tertinggi (*Highest Seam*) dari request HTTP JSON ke response JSON.
3. **Prior Art & Standar Pengujian**:
   - Menggunakan PHPUnit dengan dataset uji koordinat standar (rute datar, rute berbukit, rute perkotaan ber-gang).

## Out of Scope

1. Integrasi GPS navigasi suara *turn-by-turn* real-time berbasis audio speaker saat berkendara di jalan raya.
2. Pelacakan data lalu lintas macet real-time (*live traffic dynamic congestion*) berbasis sensor armada kendaraan (menggunakan model estimasi waktu standar dari routing provider).
3. Pemrosesan pembayaran pembelian bahan bakar atau integrasi dompet digital di dalam aplikasi.
4. Pengelolaan database spasial lokal OpenStreetMap skala penuh (misalnya instalasi OSRM/Valhalla lokal berukuran gigabyte).

## Further Notes

- Seluruh terminologi domain wajib merujuk pada `CONTEXT.md` (*Origin*, *Destination*, *Waypoint*, *Alley*, *ElevationProfile*, *BaseFuelRate*, dll.).
- Pengembangan dilakukan sesuai keputusan arsitektur di `docs/adr/0001-routing-engine-and-fuel-efficiency-model.md`.
