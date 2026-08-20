<?php

namespace App\Models;

/**
 * Class RouteStep
 * 
 * Merepresentasikan satu instruksi langkah belokan/manuver spesifik sepanjang rute.
 */
class RouteStep
{
    private string $instruction;
    private float $distanceMeters;
    private float $durationSeconds;
    private string $streetName;
    private string $maneuverType;
    private ?Coordinates $coordinates;

    /**
     * Konstruktor RouteStep.
     *
     * @param string $instruction Teks instruksi (contoh: "Belok kiri ke Jl. Sudirman sejauh 300 meter")
     * @param float $distanceMeters Jarak segmen langkah dalam meter
     * @param float $durationSeconds Estimasi durasi langkah dalam detik
     * @param string $streetName Nama jalan yang dilalui
     * @param string $maneuverType Jenis manuver (lihat class Maneuver)
     * @param Coordinates|null $coordinates Titik koordinat terjadinya manuver
     */
    public function __construct(
        string $instruction,
        float $distanceMeters,
        float $durationSeconds,
        string $streetName = '',
        string $maneuverType = Maneuver::STRAIGHT,
        ?Coordinates $coordinates = null
    ) {
        $this->instruction = $instruction;
        $this->distanceMeters = $distanceMeters;
        $this->durationSeconds = $durationSeconds;
        $this->streetName = $streetName;
        $this->maneuverType = $maneuverType;
        $this->coordinates = $coordinates;
    }

    public function getInstruction(): string
    {
        return $this->instruction;
    }

    public function getDistanceMeters(): float
    {
        return $this->distanceMeters;
    }

    public function getDurationSeconds(): float
    {
        return $this->durationSeconds;
    }

    public function getStreetName(): string
    {
        return $this->streetName;
    }

    public function getManeuverType(): string
    {
        return $this->maneuverType;
    }

    public function getCoordinates(): ?Coordinates
    {
        return $this->coordinates;
    }

    /**
     * Mengonversi objek ke array terstruktur.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'instruction' => $this->instruction,
            'distance_meters' => round($this->distanceMeters, 1),
            'distance_formatted' => $this->formatDistance($this->distanceMeters),
            'duration_seconds' => round($this->durationSeconds, 1),
            'duration_formatted' => $this->formatDuration($this->durationSeconds),
            'street_name' => $this->streetName,
            'maneuver_type' => $this->maneuverType,
            'maneuver_label' => Maneuver::getLabel($this->maneuverType),
            'coordinates' => $this->coordinates ? $this->coordinates->toArray() : null
        ];
    }

    private function formatDistance(float $meters): string
    {
        if ($meters >= 1000) {
            return round($meters / 1000, 2) . ' km';
        }
        return round($meters) . ' m';
    }

    private function formatDuration(float $seconds): string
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
        return "{$hours} jam {$remainingMinutes} mnt";
    }
}
