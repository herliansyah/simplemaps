<?php

namespace App\DTO;

use App\Models\Coordinates;
use InvalidArgumentException;

/**
 * Class RouteCalculationRequest
 * 
 * Data Transfer Object (DTO) untuk mengenkapsulasi seluruh parameter permintaan kalkulasi rute.
 */
class RouteCalculationRequest
{
    private Coordinates $origin;
    private Coordinates $destination;
    /** @var array<Coordinates> */
    private array $waypoints;
    private string $mode;
    private string $alleyPreference;
    private bool $avoidSteepSlopes;
    private string $fuelType;
    private ?float $fuelPrice;
    private ?float $baseFuelRate;
    private string $departureTime;
    private bool $optimizeWaypoints;
    private string $tollPreference;

    /**
     * Konstruktor RouteCalculationRequest.
     *
     * @param Coordinates $origin Titik keberangkatan
     * @param Coordinates $destination Titik tujuan
     * @param array<Coordinates> $waypoints Daftar titik perantara
     * @param string $mode Moda transportasi ('car', 'motorcycle', 'foot')
     * @param string $alleyPreference Preferensi jalan tikus ('avoid', 'allow', 'prefer')
     * @param bool $avoidSteepSlopes Opsi hindari tanjakan curam
     * @param string $fuelType Jenis bahan bakar ('pertalite', 'pertamax', 'solar')
     * @param float|null $fuelPrice Harga per liter bahan bakar
     * @param float|null $baseFuelRate Efisiensi kendaraan (km/L)
     * @param string $departureTime Waktu keberangkatan ('now', 'morning_rush', 'evening_rush', 'off_peak')
     * @param bool $optimizeWaypoints Opsi optimasi urutan titik singgah (TSP)
     * @param string|bool $tollPreference Preferensi jalan tol ('allow', 'avoid', 'prefer') atau boolean avoid_toll
     */
    public function __construct(
        Coordinates $origin,
        Coordinates $destination,
        array $waypoints = [],
        string $mode = 'car',
        string $alleyPreference = 'avoid',
        bool $avoidSteepSlopes = false,
        string $fuelType = 'pertalite',
        ?float $fuelPrice = null,
        ?float $baseFuelRate = null,
        string $departureTime = 'now',
        bool $optimizeWaypoints = false,
        $tollPreference = 'allow'
    ) {
        $this->origin = $origin;
        $this->destination = $destination;
        $this->waypoints = $waypoints;
        $this->mode = in_array(strtolower($mode), ['car', 'motorcycle', 'foot']) ? strtolower($mode) : 'car';
        $this->alleyPreference = in_array(strtolower($alleyPreference), ['avoid', 'allow', 'prefer']) ? strtolower($alleyPreference) : 'avoid';
        $this->avoidSteepSlopes = $avoidSteepSlopes;
        $this->fuelType = strtolower($fuelType);
        $this->fuelPrice = $fuelPrice;
        $this->baseFuelRate = $baseFuelRate;
        $this->departureTime = strtolower($departureTime);
        $this->optimizeWaypoints = $optimizeWaypoints;

        if (is_bool($tollPreference)) {
            $this->tollPreference = $tollPreference ? 'avoid' : 'allow';
        } else {
            $val = strtolower((string) $tollPreference);
            $this->tollPreference = in_array($val, ['allow', 'avoid', 'prefer']) ? $val : 'allow';
        }
    }

    public function getOrigin(): Coordinates
    {
        return $this->origin;
    }

    public function getDestination(): Coordinates
    {
        return $this->destination;
    }

    /**
     * @return array<Coordinates>
     */
    public function getWaypoints(): array
    {
        return $this->waypoints;
    }

    public function setWaypoints(array $waypoints): void
    {
        $this->waypoints = $waypoints;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function getAlleyPreference(): string
    {
        return $this->alleyPreference;
    }

    public function shouldAvoidSteepSlopes(): bool
    {
        return $this->avoidSteepSlopes;
    }

    public function getFuelType(): string
    {
        return $this->fuelType;
    }

    public function getFuelPrice(): ?float
    {
        return $this->fuelPrice;
    }

    public function getBaseFuelRate(): ?float
    {
        return $this->baseFuelRate;
    }

    public function getDepartureTime(): string
    {
        return $this->departureTime;
    }

    public function shouldOptimizeWaypoints(): bool
    {
        return $this->optimizeWaypoints;
    }

    public function getTollPreference(): string
    {
        return $this->tollPreference;
    }

    public function shouldAvoidTollRoads(): bool
    {
        return $this->tollPreference === 'avoid';
    }

    public function shouldPreferTollRoads(): bool
    {
        return $this->tollPreference === 'prefer';
    }

    /**
     * Membuat objek DTO dari array data request JSON / HTTP body.
     *
     * @param array $data Data payload request
     * @return self
     * @throws InvalidArgumentException Jika koordinat origin atau destination tidak valid
     */
    public static function fromArray(array $data): self
    {
        if (empty($data['origin']) || empty($data['destination'])) {
            throw new InvalidArgumentException("Titik awal (origin) dan titik tujuan (destination) wajib diisi.");
        }

        $origin = Coordinates::fromArray($data['origin']);
        $destination = Coordinates::fromArray($data['destination']);

        $waypoints = [];
        if (!empty($data['waypoints']) && is_array($data['waypoints'])) {
            foreach ($data['waypoints'] as $wp) {
                try {
                    $waypoints[] = Coordinates::fromArray($wp);
                } catch (\Throwable $e) {
                    // Abaikan format waypoint tidak valid
                }
            }
        }

        $tollPref = 'allow';
        if (isset($data['toll_preference'])) {
            $tollPref = $data['toll_preference'];
        } elseif (!empty($data['avoid_toll_roads'])) {
            $tollPref = filter_var($data['avoid_toll_roads'], FILTER_VALIDATE_BOOLEAN) ? 'avoid' : 'allow';
        }

        return new self(
            $origin,
            $destination,
            $waypoints,
            $data['mode'] ?? 'car',
            $data['alley_preference'] ?? 'avoid',
            filter_var($data['avoid_steep_slopes'] ?? false, FILTER_VALIDATE_BOOLEAN),
            $data['fuel_type'] ?? 'pertalite',
            isset($data['fuel_price']) ? (float) $data['fuel_price'] : null,
            isset($data['base_fuel_rate']) ? (float) $data['base_fuel_rate'] : null,
            $data['departure_time'] ?? 'now',
            filter_var($data['optimize_waypoints'] ?? false, FILTER_VALIDATE_BOOLEAN),
            $tollPref
        );
    }
}
