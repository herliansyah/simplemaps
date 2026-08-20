Status: resolved
Type: task
Blocked by: 01, 02, 03, 04, 05

# Issue 06: Interactive Web Interface & Route Visualization

## Description
Mengembangkan antarmuka web interaktif menggunakan Leaflet.js, OpenStreetMap, Chart.js (grafik profil elevasi), dan panel kartu perbandingan rute.

## Acceptance Criteria
1. Peta interaktif Leaflet.js dengan marker `Origin`, `Destination`, dan `Waypoint` yang dapat digeser (*draggable*) atau diklik pada peta.
2. Form kontrol rute:
   - Pemilih moda transportasi: Mobil, Motor, Jalan Kaki.
   - Pilihan preferensi jalan tikus (*Avoid*, *Allow*, *Prefer*).
   - Saklar filter hindari tanjakan curam (*Avoid Steep Slopes*).
   - Pengaturan kendaraan (pilihan BBM, harga per liter, efisiensi km/L).
3. Panel kartu hasil rute (*Route Comparison Cards*):
   - Menampilkan kartu Rute Tercepat, Rute Paling Hemat BBM, dan Rute Jalan Tikus secara berdampingan.
   - Menampilkan jarak (km), durasi (menit/jam), total tanjakan (m), konsumsi liter, dan perkiraan biaya (Rp).
   - Menyorot rute terpilih pada peta dengan warna yang kontras.
4. Grafik Profil Elevasi visual (ketinggian vs jarak rute).
5. Panel daftar langkah belokan (*Turn-by-turn steps*).

## Dependencies
- Blocked by: 01, 02, 03, 04, 05

## Answer
- Antarmuka web interaktif selesai dibangun di `public/index.html`:
  - Visualisasi rute multi-warna Leaflet.js.
  - Form pencarian dengan autocomplete geocoding terintegrasi.
  - Pemilihan moda transportasi (Mobil, Motor, Jalan Kaki).
  - Banner perbandingan estimasi penghematan bensin (Liter dan Rupiah).
  - Grafik profil elevasi Chart.js interaktif.
  - Daftar langkah navigasi belokan (*turn-by-turn steps*).
