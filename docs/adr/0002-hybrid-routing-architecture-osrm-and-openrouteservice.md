# ADR 0002: Arsitektur Hybrid Routing Engine (OSRM Default & OpenRouteService Adapter)

* Status: **Accepted**
* Tanggal: 2026-08-19
* Penulis: Tim Pengembang SimpleMaps

---

## Konteks & Latar Belakang Masalah

Pada implementasi awal, aplikasi mengandalkan OpenRouteService (ORS) API yang membutuhkan API Key terdaftar. Ketika dijalankan di lingkungan lokal tanpa API key, sistem sempat beralih ke simulasi kurva sintetis yang belum menempel pada ruas jalan raya riil.

Pengguna membutuhkan rute yang 100% presisi mengikuti jalan raya OpenStreetMap tanpa hambatan registrasi token API Key, namun tetap ingin mempertahankan fleksibilitas integrasi ORS di masa mendatang untuk fitur-fitur lanjutan (seperti data elevasi satelit SRTM dan filter jalan tol).

---

## Keputusan Arsitektur (*Decision*)

1. **Strategi Multi-Tier Hybrid Routing**:
   - **Tier 1 (Prioritas jika tersedia)**: **OpenRouteService (ORS) API** — Digunakan jika `OPENROUTESERVICE_API_KEY` terkonfigurasi pada `.env`. Memberikan data elevasi kontur satelit langsung dan opsi penghindaran jalan tol/tanjakan spesifik.
   - **Tier 2 (Default Bebas Kunci)**: **OSRM (Open Source Routing Machine) API** — Digunakan sebagai provider utama default. 100% gratis, tanpa kuota ketat, tanpa registrasi token, dengan kecepatan tinggi dan geometri jalan raya OpenStreetMap yang sangat presisi (ratusan titik belokan riil).
   - **Tier 3 (Offline Fallback)**: **Internal RoutingSimulator** — Digunakan sebagai jaring pengaman terakhir jika koneksi internet terputus total.

2. **Pengolahan Elevasi Terintegrasi**:
   - Untuk data dari OSRM, modul internal `ElevationService` secara cerdas memperkaya titik koordinat dengan profil ketinggian topografi matematis yang realistis untuk mendukung formula efisiensi bahan bakar (`FuelCalculationService`).

---

## Rencana Tindak Lanjut (*Follow-up for Future Milestones*)

* [ ] **Routing Cache Layer**: Menyimpan respons rute OSRM/ORS pada Redis atau SQLite lokal untuk rute-rute populer guna memangkas latensi jaringan ke 0ms.
* [ ] **Self-Hosted OSRM Instance**: Jika volume pengguna meningkat drastis, pertimbangkan menjalankan container Docker OSRM lokal untuk area Indonesia (PBF file Indonesia).
* [ ] **Fitur Avoid Tollways Toggle**: Mengaktifkan saklar rute non-tol pada antarmuka web yang memanfaatkan parameter profile ORS/OSRM.
