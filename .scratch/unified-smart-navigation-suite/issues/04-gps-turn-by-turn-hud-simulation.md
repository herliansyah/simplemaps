# Issue 04: Real-Time GPS Turn-by-Turn HUD Navigation Simulation

## Deskripsi
Implementasi simulator kokpit navigasi GPS Turn-by-Turn interaktif dengan animasi rotasi marker kendaraan, kontrol playback kecepatan, panel belokan dinamis, dan progress bar perjalanan.

## Kriteria Penerimaan (Acceptance Criteria)
1. Tombol "Mulai Simulasi Navigasi HUD" pada kartu rute aktif.
2. Modal Cockpit Navigasi (`#navigation-hud-modal`) dengan tampilan HUD futuristik (support tema Dark/Light).
3. Kontrol Navigasi: Tombol Play / Pause, Reset, Step Forward, Step Backward, dan Speed Selector (1x, 2x, 5x, 10x).
4. Animasi pergerakan marker kendaraan dengan rotasi sudut (*bearing angle*) yang dinamis mengikuti kelokan jalan di peta Leaflet.
5. Panel Atas HUD: Ikon manuver belokan berikutnya, jarak ke belokan, nama jalan berikutnya, sisa jarak total, dan sisa waktu ETA.
6. Progress bar perjalanan interaktif yang dapat di-drag/scrubbing ke titik mana pun di sepanjang rute.
