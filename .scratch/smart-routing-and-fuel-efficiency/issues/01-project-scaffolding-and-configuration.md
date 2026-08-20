Status: resolved
Type: task

# Issue 01: Project Scaffolding, Autoloading & Configuration Setup

## Description
Mempersiapkan struktur dasar proyek PHP, konfigurasi dependensi (`composer.json`), sistem autoloading (PSR-4), penanganan konfigurasi environment (`.env` / `config.php`), serta entry point HTTP dan router dasar.

## Acceptance Criteria
1. File `composer.json` terdefinisi dengan autoloader PSR-4 untuk namespace `App\\`.
2. Struktur folder `src/` (Controllers, Services, Models, Utils) dan `public/` (index.php, assets) terstruktur rapi.
3. Manajemen konfigurasi mendukung pembacaan API Key (OpenRouteService, dsb.) dan harga BBM default.
4. Error handler dasar dan response helper JSON tersedia.

## Dependencies
None.

## Answer
- `composer.json` telah dikonfigurasi dengan standar PSR-4 (`App\\` -> `src/`, `Tests\\` -> `tests/`).
- Class helper `App\Utils\Env` menangani parsing `.env` dan `.env.example`.
- Class `App\Utils\Response` menyediakan formatter JSON terstandarisasi.
- Class `App\Utils\Router` menyediakan perutean HTTP fleksibel (GET, POST, OPTIONS) dan auto-dispatching.
- File konfigurasi `config/config.php` telah disiapkan.
- Entry point `public/index.php` siap mengeksekusi request.
