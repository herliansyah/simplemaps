# Issue 02: Open-Meteo Route Weather Integration & Safety Alerts

## Deskripsi
Integrasi prakiraan cuaca real-time di sepanjang rute perjalanan menggunakan Open-Meteo Weather API serta peringatan keselamatan jalan licin saat hujan lebat.

## Kriteria Penerimaan (Acceptance Criteria)
1. Buat `WeatherProviderInterface` dan `OpenMeteoWeatherAdapter` (`https://api.open-meteo.com/v1/forecast`).
2. `WeatherService` mengambil kondisi cuaca di titik awal, tengah, dan akhir rute (`temperature_celsius`, `weather_code`, `condition_label`, `precipitation_mm`, `is_rainy`).
3. Menghasilkan alert keselamatan (misal: "Peringatan Jalan Licin / Visibilitas Terbatas" jika `precipitation_mm >= 3.0` atau `is_rainy` untuk motor).
4. Kartu rute di UI menampilkan Weather Badge interaktif dengan suhu dan status cuaca.
5. Unit test `WeatherServiceTest` lulus 100%.
