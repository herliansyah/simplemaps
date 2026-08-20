Status: resolved
Type: task
Blocked by: 01

# 02 — CartoDB Dark Matter Leaflet Tile Layer & Neon Route Polylines

**What to build:** Mengintegrasikan layer peta CartoDB Dark Matter saat dark mode aktif dan OpenStreetMap standar saat light mode, serta menyesuaikan palet warna polyline rute menjadi warna neon kontras tinggi di latar peta gelap.

**Blocked by:** 01 — Theme State Management, Header Toggle Button & OS Preference Detection

## Acceptance Criteria
- [x] Peta beralih ke layer CartoDB Dark Matter saat Dark Mode aktif dan kembali ke OpenStreetMap saat Light Mode aktif secara mulus tanpa mereset marker atau rute.
- [x] Warna polyline rute menggunakan palet neon kontras tinggi (Sky Blue Neon, Emerald Neon, Amber Vivid) pada mode gelap.
- [x] Tooltip dan popup marker Leaflet disesuaikan dengan tema gelap.

## Answer
- Telah diimplementasikan `updateMapTileLayer()` yang mengganti tile layer ke CartoDB Dark Matter saat mode gelap dan `matchRouteDarkColor()` dengan palet neon tajam.
