<?php

namespace App\Models;

/**
 * Class RouteWeatherInfo
 *
 * Value Object yang merepresentasikan analisis kondisi cuaca di koridor rute dan peringatan keselamatan.
 */
class RouteWeatherInfo
{
    private float $temperatureCelsius;
    private int $weatherCode;
    private string $conditionLabel;
    private string $weatherIcon;
    private float $precipitationMm;
    private bool $isRainy;
    private ?string $safetyAlert;

    /**
     * @param float $temperatureCelsius Suhu dalam derajat Celsius
     * @param int $weatherCode Kode cuaca standar WMO
     * @param string $conditionLabel Deskripsi cuaca (Cerah, Berawan, Hujan Ringan, dll)
     * @param string $weatherIcon Kelas ikon FontAwesome
     * @param float $precipitationMm Curah hujan dalam mm/jam
     * @param bool $isRainy Apakah kondisi hujan
     * @param string|null $safetyAlert Pesan peringatan keselamatan jika cuaca ekstrem/hujan
     */
    public function __construct(
        float $temperatureCelsius = 29.0,
        int $weatherCode = 1,
        string $conditionLabel = 'Sebagian Berawan',
        string $weatherIcon = 'fa-solid fa-cloud-sun',
        float $precipitationMm = 0.0,
        bool $isRainy = false,
        ?string $safetyAlert = null
    ) {
        $this->temperatureCelsius = $temperatureCelsius;
        $this->weatherCode = $weatherCode;
        $this->conditionLabel = $conditionLabel;
        $this->weatherIcon = $weatherIcon;
        $this->precipitationMm = $precipitationMm;
        $this->isRainy = $isRainy;
        $this->safetyAlert = $safetyAlert;
    }

    public function getTemperatureCelsius(): float
    {
        return $this->temperatureCelsius;
    }

    public function getWeatherCode(): int
    {
        return $this->weatherCode;
    }

    public function getConditionLabel(): string
    {
        return $this->conditionLabel;
    }

    public function getWeatherIcon(): string
    {
        return $this->weatherIcon;
    }

    public function getPrecipitationMm(): float
    {
        return $this->precipitationMm;
    }

    public function isRainy(): bool
    {
        return $this->isRainy;
    }

    public function hasSafetyAlert(): bool
    {
        return !empty($this->safetyAlert);
    }

    public function getSafetyAlert(): ?string
    {
        return $this->safetyAlert;
    }

    public function toArray(): array
    {
        return [
            'temperature_celsius' => round($this->temperatureCelsius, 1),
            'temperature_formatted' => round($this->temperatureCelsius) . '°C',
            'weather_code' => $this->weatherCode,
            'condition_label' => $this->conditionLabel,
            'weather_icon' => $this->weatherIcon,
            'precipitation_mm' => round($this->precipitationMm, 1),
            'is_rainy' => $this->isRainy,
            'has_safety_alert' => $this->hasSafetyAlert(),
            'safety_alert' => $this->safetyAlert
        ];
    }
}
