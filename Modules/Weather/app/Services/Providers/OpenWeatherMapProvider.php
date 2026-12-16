<?php

namespace Modules\Weather\Services\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Modules\Weather\Contracts\WeatherProviderInterface;
use Throwable;

class OpenWeatherMapProvider implements WeatherProviderInterface
{
    /**
     * {@inheritDoc}
     */
    public function fetchCurrentWeather(float $lat, float $lng): ?array
    {
        $apiKey = (string) config('weather.weather.api_key', '');
        $baseUrl = (string) config('weather.weather.base_url', 'https://api.openweathermap.org/data/2.5/weather');
        $timeout = max(1, min(5, (int) config('weather.weather.timeout_seconds', 4)));

        if ($apiKey === '' || $baseUrl === '') {
            return null;
        }

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->get($baseUrl, [
                    'lat' => $lat,
                    'lon' => $lng,
                    'appid' => $apiKey,
                    'units' => 'metric',
                    'lang' => 'id',
                ]);

            if (! $response->successful()) {
                return null;
            }

            $payload = $response->json();

            if (! is_array($payload) || ! isset($payload['main']['temp'], $payload['main']['humidity'])) {
                return null;
            }

            $weatherEntry = $payload['weather'][0] ?? [];
            $weatherCode = isset($weatherEntry['id']) ? (int) $weatherEntry['id'] : null;

            // OpenWeatherMap returns wind speed in m/s when units=metric; convert to km/h.
            $windSpeedMs = (float) ($payload['wind']['speed'] ?? 0.0);
            $windSpeedKmh = round($windSpeedMs * 3.6, 1);

            $rainfall = $this->extractRainfallMmPerHour($payload);
            [$condition, $conditionLabel, $isRain] = $this->mapCondition($weatherCode, $rainfall);

            $observedAt = isset($payload['dt']) && is_numeric($payload['dt'])
                ? CarbonImmutable::createFromTimestampUTC((int) $payload['dt'])->toIso8601String()
                : CarbonImmutable::now('UTC')->toIso8601String();

            return [
                'temperature' => round((float) $payload['main']['temp'], 1),
                'humidity' => (int) $payload['main']['humidity'],
                'wind_speed' => $windSpeedKmh,
                'rainfall' => $rainfall,
                'weather_code' => $weatherCode,
                'condition' => $condition,
                'condition_label' => $conditionLabel,
                'is_rain' => $isRain,
                'provider' => $this->name(),
                'observed_at' => $observedAt,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'openweathermap';
    }

    /**
     * Extract hourly rainfall intensity (mm/h) from OpenWeatherMap payload.
     *
     * @param  array<string, mixed>  $payload
     */
    private function extractRainfallMmPerHour(array $payload): float
    {
        if (isset($payload['rain']['1h']) && is_numeric($payload['rain']['1h'])) {
            return round((float) $payload['rain']['1h'], 2);
        }

        if (isset($payload['rain']['3h']) && is_numeric($payload['rain']['3h'])) {
            return round(((float) $payload['rain']['3h']) / 3.0, 2);
        }

        return 0.0;
    }

    /**
     * Map OpenWeatherMap condition ID and rainfall to normalized BikePath status.
     *
     * @return array{0: string, 1: string, 2: bool}
     */
    private function mapCondition(?int $weatherCode, float $rainfall): array
    {
        $heavyRainThreshold = (float) config('weather.thresholds.heavy_rain_mm_per_hour', 10.0);
        $thunderstormCodes = (array) config('weather.thresholds.thunderstorm_codes', []);

        if ($weatherCode !== null && in_array($weatherCode, $thunderstormCodes, true)) {
            return ['thunderstorm', 'Badai Petir', true];
        }

        if ($rainfall >= $heavyRainThreshold || ($weatherCode !== null && in_array($weatherCode, [502, 503, 504, 522], true))) {
            return ['heavy_rain', 'Hujan Lebat', true];
        }

        if ($weatherCode !== null && $weatherCode >= 300 && $weatherCode < 600) {
            return ['rain', 'Hujan', true];
        }

        if ($rainfall > 0.0) {
            return ['rain', 'Hujan Ringan', true];
        }

        if ($weatherCode !== null && $weatherCode >= 700 && $weatherCode < 800) {
            return ['mist', 'Berkabut', false];
        }

        if ($weatherCode !== null && $weatherCode > 800) {
            return ['clouds', 'Berawan', false];
        }

        return ['clear', 'Cerah', false];
    }
}
