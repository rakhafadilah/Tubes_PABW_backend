<?php

namespace Modules\Weather\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\Weather\Contracts\WeatherProviderInterface;
use Modules\Weather\Enums\WeatherSeverity;
use Modules\Weather\Models\WeatherAlert;
use Modules\Weather\Models\WeatherLog;
use Modules\Weather\Notifications\WeatherAlertNotification;
use Throwable;

class WeatherService
{
    public function __construct(
        private readonly WeatherProviderInterface $provider,
        private readonly WeatherAlertEvaluator $evaluator,
    ) {}

    /**
     * Fetch current weather for the given coordinates with caching, fallback, and severe alert evaluation.
     *
     * @return array<string, mixed>
     */
    public function getCurrentWeather(float $lat, float $lng, ?User $user = null): array
    {
        $precision = (int) config('weather.weather.coordinate_precision', 2);
        $latRounded = round($lat, $precision);
        $lngRounded = round($lng, $precision);

        $freshKey = $this->cacheKey('fresh', $latRounded, $lngRounded);
        $fallbackKey = $this->cacheKey('fallback', $latRounded, $lngRounded);

        $cachedFresh = Cache::get($freshKey);
        if (is_array($cachedFresh)) {
            $evaluation = $this->evaluator->evaluate($cachedFresh);
            $alertTriggered = $this->handleSevereAlert(
                user: $user,
                evaluation: $evaluation,
                weatherLogId: $cachedFresh['weather_log_id'] ?? null,
                latRounded: $latRounded,
                lngRounded: $lngRounded,
            );

            return $this->formatSuccessResponse(
                weatherData: $cachedFresh,
                evaluation: $evaluation,
                isCached: false,
                alertTriggered: $alertTriggered,
                message: 'Data cuaca real-time berhasil dimuat.',
            );
        }

        $weatherData = $this->fetchFromProviderSafely($lat, $lng);

        if ($weatherData !== null) {
            $evaluation = $this->evaluator->evaluate($weatherData);
            $weatherLog = $this->persistWeatherLog($weatherData, $evaluation, $latRounded, $lngRounded);

            $cacheablePayload = $weatherData + [
                'weather_log_id' => $weatherLog?->id,
            ];

            $freshTtl = max(1, (int) config('weather.weather.cache_ttl_seconds', 180));
            $fallbackTtl = max($freshTtl, (int) config('weather.weather.fallback_cache_ttl_seconds', 3600));

            Cache::put($freshKey, $cacheablePayload, $freshTtl);
            Cache::put($fallbackKey, $cacheablePayload, $fallbackTtl);

            $alertTriggered = $this->handleSevereAlert(
                user: $user,
                evaluation: $evaluation,
                weatherLogId: $weatherLog?->id,
                latRounded: $latRounded,
                lngRounded: $lngRounded,
            );

            return $this->formatSuccessResponse(
                weatherData: $weatherData,
                evaluation: $evaluation,
                isCached: false,
                alertTriggered: $alertTriggered,
                message: 'Data cuaca real-time berhasil dimuat.',
            );
        }

        $fallbackData = Cache::get($fallbackKey);
        if (is_array($fallbackData)) {
            $evaluation = $this->evaluator->evaluate($fallbackData);

            return $this->formatSuccessResponse(
                weatherData: $fallbackData,
                evaluation: $evaluation,
                isCached: true,
                alertTriggered: false,
                message: 'Data cuaca real-time tidak tersedia',
            );
        }

        return [
            'status_code' => 503,
            'is_available' => false,
            'is_cached' => false,
            'temperature' => null,
            'humidity' => null,
            'wind_speed' => null,
            'rainfall' => null,
            'weather_code' => null,
            'condition' => null,
            'condition_label' => null,
            'is_rain' => false,
            'is_severe' => false,
            'alert_triggered' => false,
            'severity' => null,
            'voice_alert' => 'Data cuaca real-time sedang tidak tersedia.',
            'provider' => $this->provider->name(),
            'observed_at' => null,
            'message' => 'Data cuaca real-time tidak tersedia',
        ];
    }

    /**
     * Call the external weather provider without allowing exceptions to bubble up.
     *
     * @return array<string, mixed>|null
     */
    private function fetchFromProviderSafely(float $lat, float $lng): ?array
    {
        try {
            return $this->provider->fetchCurrentWeather($lat, $lng);
        } catch (Throwable $exception) {
            Log::warning('Weather provider failed.', [
                'provider' => $this->provider->name(),
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Persist a rounded-coordinate weather log snapshot safely.
     *
     * @param  array<string, mixed>  $weatherData
     * @param  array<string, mixed>  $evaluation
     */
    private function persistWeatherLog(
        array $weatherData,
        array $evaluation,
        float $latRounded,
        float $lngRounded,
    ): ?WeatherLog {
        try {
            return WeatherLog::query()->create([
                'lat_rounded' => $latRounded,
                'lng_rounded' => $lngRounded,
                'temperature' => $weatherData['temperature'],
                'humidity' => $weatherData['humidity'],
                'wind_speed' => $weatherData['wind_speed'],
                'rainfall' => $weatherData['rainfall'] ?? 0.0,
                'weather_code' => $weatherData['weather_code'] ?? null,
                'condition' => $weatherData['condition'],
                'condition_label' => $weatherData['condition_label'],
                'is_rain' => (bool) ($weatherData['is_rain'] ?? false),
                'severity' => $evaluation['severity']->value,
                'provider' => $weatherData['provider'] ?? $this->provider->name(),
                'observed_at' => $weatherData['observed_at'] ?? now('UTC'),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Failed to persist weather log snapshot.', [
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Create a severe weather alert and dispatch notification if cooldown has elapsed.
     *
     * @param  array<string, mixed>  $evaluation
     */
    private function handleSevereAlert(
        ?User $user,
        array $evaluation,
        ?int $weatherLogId,
        float $latRounded,
        float $lngRounded,
    ): bool {
        if ($user === null || ! ($evaluation['is_severe'] ?? false)) {
            return false;
        }

        /** @var WeatherSeverity $severity */
        $severity = $evaluation['severity'];
        $cooldownMinutes = max(1, (int) config('weather.alerts.cooldown_minutes', 15));

        try {
            $alreadySentRecently = WeatherAlert::query()
                ->where('user_id', $user->id)
                ->where('severity', $severity->value)
                ->where('triggered_at', '>=', now()->subMinutes($cooldownMinutes))
                ->exists();

            if ($alreadySentRecently) {
                return false;
            }

            $alert = WeatherAlert::query()->create([
                'user_id' => $user->id,
                'weather_log_id' => $weatherLogId,
                'severity' => $severity->value,
                'alert_type' => $evaluation['alert_type'],
                'title' => $evaluation['title'],
                'message' => $evaluation['message'],
                'voice_text' => $evaluation['voice_alert'],
                'lat_rounded' => $latRounded,
                'lng_rounded' => $lngRounded,
                'is_read' => false,
                'triggered_at' => now(),
            ]);

            $user->notify(new WeatherAlertNotification($alert));

            return true;
        } catch (Throwable $exception) {
            Log::warning('Failed to process severe weather alert.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Format a standardized weather response payload.
     *
     * @param  array<string, mixed>  $weatherData
     * @param  array<string, mixed>  $evaluation
     * @return array<string, mixed>
     */
    private function formatSuccessResponse(
        array $weatherData,
        array $evaluation,
        bool $isCached,
        bool $alertTriggered,
        string $message,
    ): array {
        /** @var WeatherSeverity $severity */
        $severity = $evaluation['severity'];

        return [
            'status_code' => 200,
            'is_available' => true,
            'is_cached' => $isCached,
            'temperature' => (float) $weatherData['temperature'],
            'humidity' => (int) $weatherData['humidity'],
            'wind_speed' => (float) $weatherData['wind_speed'],
            'rainfall' => (float) ($weatherData['rainfall'] ?? 0.0),
            'weather_code' => $weatherData['weather_code'] ?? null,
            'condition' => (string) $weatherData['condition'],
            'condition_label' => (string) $weatherData['condition_label'],
            'is_rain' => (bool) ($weatherData['is_rain'] ?? false),
            'is_severe' => (bool) $evaluation['is_severe'],
            'alert_triggered' => $alertTriggered,
            'severity' => $severity->value,
            'voice_alert' => (string) $evaluation['voice_alert'],
            'provider' => (string) ($weatherData['provider'] ?? $this->provider->name()),
            'observed_at' => $weatherData['observed_at'] ?? null,
            'message' => $message,
        ];
    }

    private function cacheKey(string $scope, float $latRounded, float $lngRounded): string
    {
        return sprintf('weather:%s:%.4f:%.4f', $scope, $latRounded, $lngRounded);
    }
}
