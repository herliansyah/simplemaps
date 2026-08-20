<?php

namespace App\Utils;

/**
 * Class Router
 * 
 * Pengelola perutean (routing) HTTP untuk mengarahkan request ke Controller yang sesuai.
 */
class Router
{
    /**
     * Daftar rute yang terdaftar.
     * 
     * @var array<string, array<string, callable|array>>
     */
    private array $routes = [];

    /**
     * Mendaftarkan rute dengan metode GET.
     *
     * @param string $path Jalur URL
     * @param callable|array $handler Handler aksi (closure atau [ControllerClass, 'method'])
     * @return void
     */
    public function get(string $path, $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    /**
     * Mendaftarkan rute dengan metode POST.
     *
     * @param string $path Jalur URL
     * @param callable|array $handler Handler aksi (closure atau [ControllerClass, 'method'])
     * @return void
     */
    public function post(string $path, $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    /**
     * Menambahkan rute ke daftar internal.
     *
     * @param string $method Metode HTTP
     * @param string $path Jalur URL
     * @param callable|array $handler Handler aksi
     * @return void
     */
    private function addRoute(string $method, string $path, $handler): void
    {
        $normalizedPath = '/' . trim($path, '/');
        $this->routes[$method][$normalizedPath] = $handler;
    }

    /**
     * Menjalankan router berdasarkan request saat ini.
     *
     * @param string $uri URI request saat ini
     * @param string $method Metode HTTP request saat ini
     * @return void
     */
    public function dispatch(string $uri, string $method): void
    {
        // Tangani preflight OPTIONS request untuk CORS
        if ($method === 'OPTIONS') {
            http_response_code(200);
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
            exit;
        }

        // Bersihkan query string dari URI
        $parsedUri = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = '/' . trim($parsedUri, '/');

        // Hilangkan subpath jika aplikasi berada di subdirektori (misal /simplemaps/public)
        $scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($scriptName !== '/' && $scriptName !== '.' && strpos($path, $scriptName) === 0) {
            $path = substr($path, strlen($scriptName));
            $path = '/' . trim($path, '/');
        }

        // 1. Coba pencocokan rute langsung
        $handler = $this->routes[$method][$path] ?? null;

        // 2. Jika tidak ditemukan, coba cari rute yang berakhiran dengan endpoint terdaftar
        if (!$handler && isset($this->routes[$method])) {
            foreach ($this->routes[$method] as $registeredPath => $registeredHandler) {
                if (substr($path, -strlen($registeredPath)) === $registeredPath) {
                    $handler = $registeredHandler;
                    break;
                }
            }
        }

        if ($handler !== null) {
            if (is_callable($handler)) {
                call_user_func($handler);
                return;
            }

            if (is_array($handler) && count($handler) === 2) {
                list($class, $action) = $handler;
                if (class_exists($class)) {
                    $controller = new $class();
                    if (method_exists($controller, $action)) {
                        $controller->$action();
                        return;
                    }
                }
            }
        }

        Response::error("Rute {$method} {$path} tidak ditemukan.", 404);
    }
}
