<?php

namespace App\Utils;

/**
 * Class Response
 * 
 * Helper utilitas untuk mengirimkan respons HTTP terstruktur dalam format JSON.
 */
class Response
{
    /**
     * Mengirimkan respons JSON sukses.
     *
     * @param mixed $data Data payload respons
     * @param string $message Pesan respons
     * @param int $statusCode Kode status HTTP
     * @return void
     */
    public static function json($data, string $message = 'Success', int $statusCode = 200): void
    {
        while (ob_get_level()) {
            ob_end_clean();
        }

        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Mengirimkan respons JSON error.
     *
     * @param string $message Pesan kesalahan
     * @param int $statusCode Kode status HTTP
     * @param mixed $errors Rincian error tambahan jika ada
     * @return void
     */
    public static function error(string $message, int $statusCode = 400, $errors = null): void
    {
        while (ob_get_level()) {
            ob_end_clean();
        }

        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

        $payload = [
            'success' => false,
            'message' => $message
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
