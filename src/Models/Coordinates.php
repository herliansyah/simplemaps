<?php

namespace App\Models;

use InvalidArgumentException;

/**
 * Class Coordinates
 * 
 * Value Object untuk merepresentasikan titik koordinat geografis (Latitude, Longitude, dan Ketinggian opsional).
 */
class Coordinates
{
    private float $latitude;
    private float $longitude;
    private ?float $elevation;

    /**
     * Konstruktor Coordinates.
     *
     * @param float $latitude Garis lintang (-90 hingga 90)
     * @param float $longitude Garis bujur (-180 hingga 180)
     * @param float|null $elevation Ketinggian di atas permukaan laut dalam meter (opsional)
     * @throws InvalidArgumentException Jika nilai koordinat di luar rentang valid
     */
    public function __construct(float $latitude, float $longitude, ?float $elevation = null)
    {
        if ($latitude < -90.0 || $latitude > 90.0) {
            throw new InvalidArgumentException("Latitude harus bernilai antara -90 dan 90 derajat.");
        }

        if ($longitude < -180.0 || $longitude > 180.0) {
            throw new InvalidArgumentException("Longitude harus bernilai antara -180 dan 180 derajat.");
        }

        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->elevation = $elevation;
    }

    /**
     * Mendapatkan garis lintang.
     *
     * @return float
     */
    public function getLatitude(): float
    {
        return $this->latitude;
    }

    /**
     * Mendapatkan garis bujur.
     *
     * @return float
     */
    public function getLongitude(): float
    {
        return $this->longitude;
    }

    /**
     * Mendapatkan ketinggian elevasi jika tersedia.
     *
     * @return float|null
     */
    public function getElevation(): ?float
    {
        return $this->elevation;
    }

    /**
     * Mengatur nilai elevasi.
     *
     * @param float|null $elevation Ketinggian dalam meter
     * @return void
     */
    public function setElevation(?float $elevation): void
    {
        $this->elevation = $elevation;
    }

    /**
     * Mengonversi ke array sederhana [lat, lng, elevation].
     *
     * @return array<string, float|null>
     */
    public function toArray(): array
    {
        return [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'elevation' => $this->elevation
        ];
    }

    /**
     * Membuat objek Coordinates dari format array [lat, lng] atau [lng, lat] GeoJSON.
     *
     * @param array $data Data koordinat
     * @param bool $isGeoJsonFormat Jika true, urutan data adalah [longitude, latitude, elevation?]
     * @return self
     */
    public static function fromArray(array $data, bool $isGeoJsonFormat = false): self
    {
        if ($isGeoJsonFormat) {
            $lng = (float) ($data[0] ?? 0);
            $lat = (float) ($data[1] ?? 0);
            $ele = isset($data[2]) ? (float) $data[2] : null;
            return new self($lat, $lng, $ele);
        }

        $lat = (float) ($data['latitude'] ?? $data['lat'] ?? $data[0] ?? 0);
        $lng = (float) ($data['longitude'] ?? $data['lng'] ?? $data['lon'] ?? $data[1] ?? 0);
        $ele = isset($data['elevation']) || isset($data['ele']) ? (float) ($data['elevation'] ?? $data['ele']) : null;

        return new self($lat, $lng, $ele);
    }
}
