# Issue 01: Toll Roads Filtering & Integrated Trip Cost

## Deskripsi
Implementasi filter jalan tol (Opsi Menghindari Jalan Tol / Non-Tol), estimasi tarif tol Golongan 1 di Indonesia, serta kalkulasi total biaya perjalanan terpadu (`Biaya BBM + Tarif Tol`).

## Kriteria Penerimaan (Acceptance Criteria)
1. DTO `RouteCalculationRequest` memiliki opsi `avoid_toll_roads: bool` (default `false`).
2. `TollRoadService` mendeteksi segmen jalan tol dari lintasan OSRM/ORS dan menghitung panjang segmen tol (km).
3. Mengkalkulasi estimasi tarif tol Golongan 1 (standar rata-rata Rp 1.100 / km).
4. `RouteAlternative` dan `RoutePlan` menyajikan rincian `toll_calculation` dan `total_trip_cost_idr`.
5. Kartu rute di UI menampilkan badge tarif tol dan total biaya terpadu jika melewati jalan tol.
6. Unit test `TollRoadServiceTest` lulus 100%.
