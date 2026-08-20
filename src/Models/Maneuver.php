<?php

namespace App\Models;

/**
 * Class Maneuver
 * 
 * Tipe dan ikon manuver pergerakan rute jalan.
 */
class Maneuver
{
    public const DEPART = 'depart';
    public const ARRIVE = 'arrive';
    public const STRAIGHT = 'straight';
    public const TURN_LEFT = 'turn_left';
    public const TURN_RIGHT = 'turn_right';
    public const TURN_SLIGHT_LEFT = 'turn_slight_left';
    public const TURN_SLIGHT_RIGHT = 'turn_slight_right';
    public const TURN_SHARP_LEFT = 'turn_sharp_left';
    public const TURN_SHARP_RIGHT = 'turn_sharp_right';
    public const UTURN = 'uturn';
    public const ROUNDABOUT = 'roundabout';

    /**
     * Mendapatkan label bahasa Indonesia yang ramah pengguna untuk instruksi manuver.
     *
     * @param string $type Jenis manuver
     * @return string
     */
    public static function getLabel(string $type): string
    {
        $labels = [
            self::DEPART => 'Mulai perjalanan',
            self::ARRIVE => 'Tiba di tujuan',
            self::STRAIGHT => 'Lurus terus',
            self::TURN_LEFT => 'Belok kiri',
            self::TURN_RIGHT => 'Belok kanan',
            self::TURN_SLIGHT_LEFT => 'Ambil sedikit ke kiri',
            self::TURN_SLIGHT_RIGHT => 'Ambil sedikit ke kanan',
            self::TURN_SHARP_LEFT => 'Belok tajam ke kiri',
            self::TURN_SHARP_RIGHT => 'Belok tajam ke kanan',
            self::UTURN => 'Putar balik',
            self::ROUNDABOUT => 'Masuki bundaran jalan',
        ];

        return $labels[$type] ?? 'Lanjutkan perjalanan';
    }
}
