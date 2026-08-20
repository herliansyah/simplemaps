Status: resolved
Type: task
Blocked by: 01, 02

# 03 — Dark Mode Sidebar Components & Chart.js Dark Grid Styling

**What to build:** Menyesuaikan seluruh elemen antarmuka sidebar (form input, panel opsi, kartu rute, banner penghematan, daftar langkah belokan) dan konfigurasi grafik Chart.js ke palet gelap slate yang elegan dan nyaman di mata.

**Blocked by:** 
- 01 — Theme State Management, Header Toggle Button & OS Preference Detection
- 02 — CartoDB Dark Matter Leaflet Tile Layer & Neon Route Polylines

## Acceptance Criteria
- [x] Sidebar, header, input form, dan kartu rute memiliki styling dark slate yang konsisten (`dark:bg-slate-900`, `dark:border-slate-800`, `dark:text-slate-100`).
- [x] Grafik Chart.js beralih menggunakan dark gridline (`#334155`), label teks kontras putih (`#94a3b8`), dan area fill neon pada mode gelap.
- [x] Langkah navigasi (*Turn-by-turn steps*) dan modal autocomplete memiliki kontras dan keterbacaan yang sempurna di mode gelap.

## Answer
- Telah diimplementasikan styling kelas Tailwind dark mode pada seluruh elemen UI dan konfigurasi dark theme pada Chart.js.
