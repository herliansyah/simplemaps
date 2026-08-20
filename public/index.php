<?php

/**
 * Entry Point Utama Aplikasi SimpleMaps
 */

declare(strict_types=1);

// Definisi konstanta direktori dasar
define('BASE_PATH', dirname(__DIR__));

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$parsedPath = parse_url($requestUri, PHP_URL_PATH) ?: '/';

// Jika dijalankan via PHP Built-in Server (cli-server)
if (php_sapi_name() === 'cli-server') {
    $staticFile = BASE_PATH . '/public' . $parsedPath;
    // Sajikan file statis secara native jika ada (kecuali index.php atau folder root)
    if ($parsedPath !== '/' && $parsedPath !== '' && file_exists($staticFile) && !is_dir($staticFile)) {
        $ext = pathinfo($staticFile, PATHINFO_EXTENSION);
        if ($ext !== 'php') {
            return false;
        }
    }
}

// Autoloader Composer jika ada, atau fallback PSR-4 autoloader
if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
} else {
    spl_autoload_register(function (string $class) {
        $prefix = 'App\\';
        $baseDir = BASE_PATH . '/src/';

        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            return;
        }

        $relativeClass = substr($class, $len);
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require_once $file;
        }
    });
}

use App\Controllers\GeocodingController;
use App\Controllers\RouteCalculationController;
use App\Controllers\RouteExportController;
use App\Utils\Env;
use App\Utils\Router;
use App\Utils\Response;

// Muat environment variables
Env::load(BASE_PATH . '/.env');

// Muat konfigurasi global
$config = require BASE_PATH . '/config/config.php';

// Inisialisasi router
$router = new Router();

// Rute tes kesehatan aplikasi (health check)
$router->get('/api/health', function () use ($config) {
    Response::json([
        'status' => 'ok',
        'app' => $config['app']['name'],
        'environment' => $config['app']['env'],
        'time' => date('Y-m-d H:i:s')
    ], 'Layanan SimpleMaps beroperasi normal');
});

// Endpoint Geocoding Autocomplete & Reverse Geocoding
$router->get('/api/geocoding/search', [GeocodingController::class, 'search']);
$router->get('/api/geocoding/reverse', [GeocodingController::class, 'reverse']);

// Endpoint Kalkulasi Rute & Estimasi BBM
$router->post('/api/routes/calculate', [RouteCalculationController::class, 'calculate']);

// Endpoint Ekspor Rute ke Format GPX dan GeoJSON
$router->post('/api/routes/export/gpx', [RouteExportController::class, 'exportGpx']);
$router->post('/api/routes/export/geojson', [RouteExportController::class, 'exportGeoJson']);

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Jika request adalah halaman depan (GET /), sajikan index.html
if (($parsedPath === '/' || $parsedPath === '/index.html' || $parsedPath === '') && $requestMethod === 'GET') {
    $webFile = BASE_PATH . '/public/index.html';
    if (file_exists($webFile)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($webFile);
        exit;
    }
}

// Dispatch ke API router
$router->dispatch($requestUri, $requestMethod);
