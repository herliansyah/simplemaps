Status: ready-for-agent

# Spec: Dark Mode Theme & Night Navigation Visualization

## Problem Statement

Pengguna sering menggunakan aplikasi navigasi saat kondisi pencahayaan redup atau berkendara di malam hari. Antarmuka saat ini yang bertema putih terang (*Light Mode*) dapat menyilaukan mata (*glare*), menyebabkan kelelahan mata, dan menguras daya baterai perangkat berlayar OLED/AMOLED. Pengguna membutuhkan antarmuka ramah malam hari (*Dark Mode*) yang mencakup seluruh komponen: sidebar, header, grafik elevasi, dan peta jalan.

## Solution

SimpleMaps menghadirkan fitur **Full-Spectrum Dark Mode** yang:
1. Menyediakan tombol switch tema (*Light / Dark Theme Toggle*) dengan ikon matahari/bulan di bagian header navigasi atas.
2. Mendukung deteksi preferensi sistem operasi pengguna secara otomatis (`window.matchMedia('(prefers-color-scheme: dark)')`) serta persistensi pilihan di `localStorage` peramban.
3. Mengubah tema visual tile peta Leaflet secara dinamis ke **CartoDB Dark Matter** (`https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png`) saat mode gelap aktif, dan kembali ke OpenStreetMap standar saat mode terang aktif.
4. Menyesuaikan palet warna UI sidebar, form input, kartu rute, dan badge ke palet gelap modern (*Slate Dark: #0f172a / #1e293b*).
5. Meningkatkan kontras warna garis rute (*Neon Polyline Colors*) dan menyesuaikan grid/label grafik elevasi Chart.js agar tetap mudah dibaca dan tajam di latar gelap.

## User Stories

1. As a nighttime driver, I want to switch the application to Dark Mode, so that the screen does not blind my eyes while navigating in the dark.
2. As a user, I want a theme toggle button in the header bar, so that I can switch between light and dark modes with a single click.
3. As a mobile or desktop user, I want the app to automatically detect my OS color scheme preference upon first visit, so that I get my preferred theme without manual setup.
4. As a frequent user, I want my theme preference saved in local storage, so that it persists across browser sessions and reloads.
5. As a driver navigating at night, I want the map layer to switch to a sleek dark map tile (CartoDB Dark Matter), so that the entire screen is harmoniously dark.
6. As a user, I want the route polylines on the dark map to use high-contrast vibrant neon colors (Electric Blue, Neon Green, Vivid Amber), so that routes remain instantly distinguishable against the dark map background.
7. As an analyst or driver, I want the elevation profile chart to adapt its background, axes, gridlines, and tooltips to dark mode, so that elevation contours remain crisp and legible.
8. As a user, I want the turn-by-turn navigation steps and waypoint inputs to adapt to dark slate styling, so that the entire sidebar is comfortable to read in the dark.

## Implementation Decisions

1. **Theme State Management**:
   - Status tema disimpan di `state.theme` ('light' | 'dark').
   - Inisialisasi: Periksa `localStorage.getItem('simplemaps_theme')` ➔ jika kosong, periksa `window.matchMedia('(prefers-color-scheme: dark)').matches`.
   - Mengaktifkan class `dark` pada elemen `<html>` atau `<body>` untuk styling Tailwind Dark Mode.
2. **Dynamic Map Tile Layer Switching**:
   - `Light Mode`: OpenStreetMap Standard (`https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png`).
   - `Dark Mode`: CartoDB Dark Matter (`https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png`, subdomains: 'abcd', maxZoom: 19).
   - Saat beralih tema, layer tile lama dihapus dan tile layer baru ditambahkan ke `state.map` tanpa mereset marker atau polyline rute.
3. **Route Polyline & Chart Palette**:
   - `Light Mode Colors`: `#2563eb` (Blue), `#16a34a` (Green), `#ea580c` (Orange).
   - `Dark Mode Colors`: `#38bdf8` (Sky Blue Neon), `#4ade80` (Neon Green), `#fb923c` (Vivid Amber).
   - Chart.js: Ubah `scales.x.ticks.color`, `scales.y.ticks.color`, `scales.y.grid.color: '#334155'` saat tema berganti.

## Testing Decisions

1. **Good Test Definition**:
   - Verifikasi bahwa fungsi penggantian tema mempertahankan state input, marker rute, dan tidak memicu error visual atau memory leak pada layer Leaflet & Chart.js.
2. **Verification Points**:
   - Verifikasi fungsi toggle tema menyimpan nilai ke `localStorage`.
   - Verifikasi penggantian tile layer Leaflet berjalan mulus saat toggle diklik.
   - Verifikasi Chart.js merender ulang dengan konfigurasi warna dark mode yang benar.

## Out of Scope

1. Tema kustom berbasis warna pengguna (Custom Hex Theme Editor).
2. Mode kontras tinggi untuk disabilitas penglihatan (*High-Contrast WCAG AAA dedicated mode*).

## Further Notes

- Seluruh kode antarmuka menggunakan standar Tailwind CSS dark mode classes dan vanilla JavaScript modular.
