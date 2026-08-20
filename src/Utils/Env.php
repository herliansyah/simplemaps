<?php

namespace App\Utils;

/**
 * Class Env
 * 
 * Helper utilitas untuk membaca dan memuat konfigurasi environment (.env).
 */
class Env
{
    /**
     * Cache array nilai environment yang telah dimuat.
     * 
     * @var array<string, mixed>
     */
    private static array $variables = [];

    /**
     * Memuat file .env ke dalam environment PHP jika file tersedia.
     *
     * @param string $filePath Jalur file .env
     * @return void
     */
    public static function load(string $filePath): void
    {
        if (!file_exists($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            // Lewati baris komentar
            if (empty($line) || strpos($line, '#') === 0) {
                continue;
            }

            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);

                // Hapus tanda kutip jika ada
                $value = trim($value, '"\'');

                self::$variables[$key] = $value;
                $_ENV[$key] = $value;
                putenv("{$key}={$value}");
            }
        }
    }

    /**
     * Mendapatkan nilai environment variabel berdasarkan kunci.
     *
     * @param string $key Kunci nama environment
     * @param mixed $default Nilai default jika kunci tidak ditemukan
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        if (isset(self::$variables[$key])) {
            return self::$variables[$key];
        }

        $envValue = getenv($key);
        if ($envValue !== false) {
            return $envValue;
        }

        return $default;
    }
}
