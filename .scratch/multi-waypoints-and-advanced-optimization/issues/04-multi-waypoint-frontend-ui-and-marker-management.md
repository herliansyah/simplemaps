Status: resolved
Type: task
Blocked by: 01, 02, 03

# 04 — Dynamic Multi-Waypoint UI & Sequenced Map Markers

**What to build:** Mengembangkan antarmuka web interaktif yang memungkinkan pengguna menambah titik singgah (hingga 5 titik), menghapus titik, mengubah urutan, mengaktifkan saklar optimasi rute cerdas, serta melihat penanda nomor urut perjalanan di peta Leaflet (*Start, 1, 2..., Finish*).

**Blocked by:** 
- 01 — Route Calculation Request DTO & Centralized Formatter Refactoring
- 02 — Maneuver Density & Elevation Multiplier Cap Fine-Tuning
- 03 — Multi-Waypoint Routing Engine & TSP Sequence Optimizer

## Acceptance Criteria
- [x] Tersedia tombol "+ Tambah Titik Singgah" di sidebar dengan batas maksimal 5 titik perantara.
- [x] Setiap baris titik perantara dilengkapi form autocomplete pencarian alamat dan tombol hapus.
- [x] Saklar toggle "Optimalkan Urutan Titik Singgah (TSP)" tersedia di panel opsi.
- [x] Marker Leaflet menampilkan badge nomor urut singgah yang jelas dan interaktif.

## Answer
- `public/index.html` telah diperbarui dengan container dynamic waypoint inputs, autocomplete per baris, tombol hapus, marker nomor berurutan Leaflet (`A`, `1`, `2`... `B`), serta banner feedback hasil optimasi TSP.
