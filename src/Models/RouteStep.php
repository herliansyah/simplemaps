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

    public function getManeuver(): string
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
            'distance_formatted' => \App\Utils\Formatter::formatDistance($this->distanceMeters),
            'duration_seconds' => round($this->durationSeconds, 1),
            'duration_formatted' => \App\Utils\Formatter::formatDuration($this->durationSeconds),
            'street_name' => $this->streetName,
            'maneuver_type' => $this->maneuverType,
            'maneuver_label' => Maneuver::getLabel($this->maneuverType),
            'coordinates' => $this->coordinates ? $this->coordinates->toArray() : null
        ];
    }
}
