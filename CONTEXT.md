# SimpleMaps Domain Context & Glossary

Dokumen ini berisi definisi konsep dan istilah domain (*Ubiquitous Language*) untuk proyek **SimpleMaps**. Seluruh pengembang dan AI Agent harus menggunakan terminologi ini secara konsisten.

---

## 1. Lokasi & Titik Spasial (*Spatial Points*)

* **`Origin`**: Titik awal keberangkatan perjalanan yang ditentukan melalui GPS browser pengguna, pencarian alamat, atau penandaan langsung di peta.
* **`Destination`**: Titik tujuan akhir perjalanan yang dipilih oleh pengguna.
* **`Waypoint`**: Titik perhentian atau titik lintasan perantara antara `Origin` dan `Destination`.
* **`Coordinates`**: Pasangan garis lintang (*latitude*) dan garis bujur (*longitude*) dalam format desimal standar WGS84.

---

## 2. Moda Transportasi (*Transport Mode*)

* **`Car` (`car`)**: Moda kendaraan roda empat. Memperhitungkan batas dimensi jalan, larangan masuk gang sempit, dan kapasitas konsumsi bahan bakar mobil.
* **`Motorcycle` (`motorcycle`)**: Moda kendaraan roda dua bermotor. Memiliki fleksibilitas melalui jalan sempit/jalan tikus, konsumsi bahan bakar lebih hemat, dan kelincahan manuver.
* **`Foot` (`foot`)**: Moda pejalan kaki. Menghiraukan aturan satu arah kendaraan, dapat melewati jalur khusus pejalan kaki, tangga, dan gang kecil tanpa konsumsi bahan bakar.

---

## 3. Karakteristik & Preferensi Jalur (*Route Preferences*)

* **`Alley` (Jalan Tikus / Gang Sempit)**: Ruas jalan perumahan, gang kecil, atau jalan alternatif non-utama (*residential/service/living street*).
  * **`AvoidAlley`**: Menghindari jalan sempit/gang untuk kenyamanan berkendara di jalan utama.
  * **`AllowAlley`**: Mengizinkan jalan sempit jika merupakan rute yang wajar.
  * **`PreferAlley`**: Memprioritaskan jalan tikus/gang sempit untuk memotong jarak tempuh (khususnya untuk sepeda motor atau pejalan kaki).
* **`ElevationProfile`**: Profil ketinggian geografis sepanjang rute lintasan.
  * **`Ascent`**: Total tanjakan (kenaikan elevasi) dalam meter ($m$).
  * **`Descent`**: Total turunan (penurunan elevasi) dalam meter ($m$).
  * **`SteepSlope`**: Tanjakan atau turunan dengan kemiringan curam (grade $\ge 8\%$).
  * **`AvoidSteepSlopes`**: Preferensi untuk memprioritaskan jalan yang lebih landai demi kenyamanan, keselamatan, dan efisiensi bahan bakar.

---

## 4. Alternatif Rute (*Route Alternatives*)

* **`FastestRoute`**: Rute dengan estimasi durasi waktu tempuh paling singkat, biasanya memprioritaskan jalan utama atau jalan bebas hambatan.
* **`FuelEfficientRoute`**: Rute yang dioptimalkan untuk meminimalkan penggunaan bahan bakar dengan menyeimbangkan jarak tempuh, kecondongan elevasi (tanjakan), dan meminimalkan area rawan *stop-and-go*.
* **`AlleyAlternativeRoute`**: Rute alternatif yang memanfaatkan jalan pintas/jalan tikus.

---

## 5. Model Konsumsi Bahan Bakar (*Fuel Consumption Model*)

* **`BaseFuelRate`**: Rasio standar efisiensi bahan bakar kendaraan dalam kilometer per liter ($\text{km/L}$).
* **`ElevationMultiplier`**: Faktor pengali konsumsi bahan bakar akibat beban tanjakan ($+20\% \text{ s.d. } +40\%$).
* **`StopAndGoPenalty`**: Faktor tambahan konsumsi akibat kecepatan rendah, belokan tajam berulang, dan jalan sempit.
* **`FuelCostEstimation`**: Total perkiraan biaya bahan bakar dalam Rupiah ($\text{Rp}$) berdasarkan volume liter yang dikonsumsi dikalikan harga per liter jenis BBM yang dipilih (Pertalite, Pertamax, Solar, dsb.).

---

## 6. Navigasi & Langkah Belokan (*Turn-by-Turn Navigation*)

* **`RouteStep`**: Instruksi detail setiap manuver perjalanan (contoh: "Belok kiri ke Jl. Sudirman sejauh 300 meter").
* **`Maneuver`**: Jenis pergerakan (lurus, belok kiri, belok kanan, putar balik, tiba di tujuan).

---

## 7. Interaktivitas & Inspeksi Rute (*Interactive Inspection*)

* **`SynchronizedRouteInspection`**: Fitur interaktivitas sinkron dua arah antara daftar instruksi navigasi, marker penunjuk berdenyut (*Pulsing Target Marker*) pada peta, dan titik ketinggian pada grafik profil elevasi.
* **`WaypointOptimizer`**: Algoritma optimasi urutan titik perantara (*Traveling Salesperson Problem / TSP*) untuk meminimalkan jarak tempuh dan konsumsi bahan bakar total.

---

## 8. Pola Arsitektur Deep Modules & Domain Aggregates

* **`RoutingProviderInterface`**: Seam arsitektur untuk mengisolasi penyedia routing engine (`OsrmRoutingProvider`, `OpenRouteServiceRoutingProvider`, `SimulatorRoutingProvider`) dari core orchestrator `RoutingService`.
* **`ElevationProviderInterface`**: Seam arsitektur untuk memisahkan I/O jaringan model elevasi satelit (`OpenMeteoElevationAdapter`) dari analisis geometri matematika lereng.
* **`RoutePlan`**: Domain Aggregate Root yang merangkum keseluruhan rute alternatif, optimasi waypoint, dan perbandingan finansial efisiensi bahan bakar (`RouteComparison`).

