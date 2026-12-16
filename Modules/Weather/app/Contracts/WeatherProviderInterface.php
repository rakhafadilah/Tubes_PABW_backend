<?php

namespace Modules\Weather\Contracts;

interface WeatherProviderInterface
{
    /**
     * Fetch normalized current weather data for the given coordinates.
     *
     * Returns null when the external provider fails, times out, or is misconfigured.
     *
     * @return array{
     *     temperature: float,
     *     humidity: int,
     *     wind_speed: float,
     *     rainfall: float,
     *     weather_code: ?int,
     *     condition: string,
     *     condition_label: string,
     *     is_rain: bool,
     *     provider: string,
     *     observed_at: string,
     * }|null
     */
    public function fetchCurrentWeather(float $lat, float $lng): ?array;

    /**
     * Return the unique identifier name of this weather provider.
     */
    public function name(): string;
}
