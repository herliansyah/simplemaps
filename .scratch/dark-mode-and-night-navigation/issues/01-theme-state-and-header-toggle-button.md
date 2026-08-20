Status: resolved
Type: task

# 01 — Theme State Management, Header Toggle Button & OS Preference Detection

**What to build:** Membangun manajemen state tema (Light/Dark), tombol toggle switch dengan ikon matahari/bulan di header atas, auto-detect preferensi sistem operasi pengguna, serta penyimpanan preferensi di localStorage.

**Blocked by:** None — can start immediately.

## Acceptance Criteria
- [x] Tombol toggle tema tersedia di header navigasi dengan ikon interaktif (matahari untuk beralih ke terang, bulan untuk beralih ke gelap).
- [x] Sistem otomatis mendeteksi setelan `prefers-color-scheme: dark` jika pengguna belum memiliki preferensi tersimpan.
- [x] Pilihan tema tersimpan secara persisten di `localStorage` dan mempertahankan tema saat halaman di-refresh.
- [x] Mengaktifkan/menonaktifkan class `dark` pada elemen root dokumen.

## Answer
- Telah diimplementasikan tombol toggle di header `#btn-theme-toggle` dengan handler `toggleTheme()` dan inisialisasi tema `initTheme()` di `public/index.html`.
