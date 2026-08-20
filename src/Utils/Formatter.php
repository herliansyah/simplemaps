<?php

namespace App\Utils;

/**
 * Class Formatter
 * 
 * Helper utilitas terpusat untuk memformat metrik jarak geografis dan durasi waktu tempuh.
 */
class Formatter
{
    /**
     * Memformat jarak meter ke format teks ramah pengguna (meter atau kilometer).
     *
     * @param float $meters Jarak dalam meter
     * @return string
     */
    public static function formatDistance(float $meters): string
    {
        if ($meters >= 1000.0) {
            return round($meters / 1000.0, 2) . ' km';
        }
        return round($meters) . ' m';
    }

    /**
     * Memformat durasi detik ke format teks ramah pengguna (detik, menit, atau jam + menit).
     *
     * @param float $seconds Durasi dalam detik
     * @return string
     */
    public static function formatDuration(float $seconds): string
    {
        $sec = (int) round($seconds);
        if ($sec < 60) {
            return "{$sec} dtk";
        }

        $minutes = (int) floor($sec / 60);
        $remainingSeconds = $sec % 60;

        if ($minutes < 60) {
            return "{$minutes} mnt";
        }

        $hours = (int) floor($minutes / 60);
        $remainingMinutes = $minutes % 60;

        if ($remainingMinutes === 0) {
            return "{$hours} jam";
        }

        return "{$hours} jam {$remainingMinutes} mnt";
    }
}
