# ADR 0001: Pemilihan Routing Engine Eksternal dan Model Estimasi Konsumsi Bahan Bakar

* Status: **Accepted**
* Tanggal: 2026-08-19
* Penulis: Tim Pengembang SimpleMaps

---

## Konteks & Latar Belakang Masalah

Aplikasi SimpleMaps dirancang untuk memberikan rekomendasi rute multi-moda (Mobil, Motor, Pejalan Kaki) dengan fitur perbandingan:
1. Rute Tercepat vs Rute Paling Hemat Bahan Bakar (BBM).
2. Opsi penghindaran atau preferensi terhadap jalan tikus (*alley/narrow street*).
3. Opsi penghindaran tanjakan atau turunan curam (*steep elevation profile*).

Untuk menghitung hal tersebut secara akurat, sistem membutuhkan data grafik jalan, data kontur elevasi, dan data klasifikasi jenis jalan.

---

## Keputusan Arsitektur (*Decision*)

1. **Routing & Elevation Provider**: Menggunakan **OpenRouteService (ORS) API** (dengan GraphHopper sebagai alternatif) karena menyediakan profil kendaraan lengkap, informasi jenis permukaan jalan (*way types*), serta data elevasi kontur (*elevation surface*).
2. **Fallback Simulator**: Menyediakan mode fallback cerdas di backend PHP untuk lingkungan pengembangan lokal ketika API Key belum dikonfigurasi, menggunakan simulasi koordinat perantara, kalkulasi Haversine, dan profil elevasi sintetis.
3. **Model Kalkulasi BBM Multi-Faktor**: Estimasi konsumsi bahan bakar dihitung dengan formula:
   $$\text{Konsumsi (Liter)} = \left(\frac{\text{Jarak (km)}}{\text{BaseFuelRate}}\right) \times (1 + \text{Faktor Tanjakan}) \times (1 + \text{Faktor Jalan Tikus/Stop-and-Go})$$
4. **Backend Stack**: Menggunakan PHP Modern (Clean OOP, Service Layer terpisah antara RoutingService, FuelCalculationService, dan GeocodingService).
5. **Frontend Stack**: Leaflet.js dengan OpenStreetMap layer, Nominatim geocoding autocomplete, dan visualisasi perbandingan kartu rute.

---

## Konsekuensi & Dampak (*Consequences*)

* **Positif**:
  * Tidak perlu mengelola database spasial lokal berukuran puluhan gigabyte.
  * Respon kalkulasi rute cepat dan ringan.
  * Aplikasi langsung dapat dijalankan di lokal berkat simulator terintegrasi.
* **Tantangan / Mitigasi**:
  * Ketergantungan terhadap kuota free-tier OpenRouteService. Mitigasi: Tersedia caching rute dan fallback simulator yang andal.
