<?php

use App\Utils\Env;

return [
    'app' => [
        'name' => 'SimpleMaps',
        'env' => Env::get('APP_ENV', 'local'),
        'debug' => filter_var(Env::get('APP_DEBUG', true), FILTER_VALIDATE_BOOLEAN),
        'url' => Env::get('APP_URL', 'http://localhost/simplemaps'),
    ],
    'routing' => [
        'openrouteservice_api_key' => Env::get('OPENROUTESERVICE_API_KEY', ''),
        'default_car_fuel_rate' => (float) Env::get('DEFAULT_CAR_FUEL_RATE', 12.0),
        'default_motorcycle_fuel_rate' => (float) Env::get('DEFAULT_MOTORCYCLE_FUEL_RATE', 45.0),
    ],
    'fuel_prices' => [
        'pertalite' => (float) Env::get('FUEL_PRICE_PERTALITE', 10000),
        'pertamax' => (float) Env::get('FUEL_PRICE_PERTAMAX', 12950),
        'solar' => (float) Env::get('FUEL_PRICE_SOLAR', 6800),
    ]
];
