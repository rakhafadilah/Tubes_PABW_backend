<?php

return [
    'name' => 'Weather',

    'weather' => [
        'provider' => env('WEATHER_PROVIDER', 'openweathermap'),
        'api_key' => env('WEATHER_API_KEY'),
        'base_url' => env('WEATHER_BASE_URL', 'https://api.openweathermap.org/data/2.5/weather'),
        'timeout_seconds' => (int) env('WEATHER_HTTP_TIMEOUT', 4),
        'cache_ttl_seconds' => (int) env('WEATHER_CACHE_TTL', 180),
        'fallback_cache_ttl_seconds' => (int) env('WEATHER_FALLBACK_CACHE_TTL', 3600),
        'coordinate_precision' => 2,
    ],

    'traffic' => [
        'provider' => env('TRAFFIC_PROVIDER', 'mock'),
        'api_key' => env('TRAFFIC_API_KEY'),
        'base_url' => env('TRAFFIC_BASE_URL', 'https://routes.googleapis.com/directions/v2:computeRoutes'),
        'timeout_seconds' => (int) env('TRAFFIC_HTTP_TIMEOUT', 4),
        'cache_ttl_seconds' => (int) env('TRAFFIC_CACHE_TTL', 120),
        'max_polyline_points' => 100,
    ],

    'thresholds' => [
        'heavy_rain_mm_per_hour' => 10.0,
        'moderate_rain_mm_per_hour' => 2.5,
        'strong_wind_kmh' => 40.0,
        'moderate_wind_kmh' => 25.0,
        // OpenWeatherMap thunderstorm condition IDs (200-232)
        'thunderstorm_codes' => [200, 201, 202, 210, 211, 212, 221, 230, 231, 232],
    ],

    'alerts' => [
        'cooldown_minutes' => 15,
    ],

    'throttle' => [
        'max_attempts' => (int) env('WEATHER_THROTTLE_MAX_ATTEMPTS', 60),
        'decay_minutes' => 1,
    ],
];
