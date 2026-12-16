<?php

namespace Modules\Weather\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\Weather\Contracts\TrafficProviderInterface;
use Modules\Weather\Enums\TrafficLevel;
use Modules\Weather\Models\TrafficCondition;
use Throwable;

class TrafficService
{
    public function __construct(
        private readonly TrafficProviderInterface $provider,
    ) {}

    /**
     * Evaluate real-time traffic conditions along the given active route polyline.
     *
     * @param  array<int, array{lat: float|int|string, lng: float|int|string}>  $polyline
     * @return array<string, mixed>
     */
    public function getRouteTraffic(float $lat, float $lng, array $polyline): array
    {
        $normalizedPolyline = $this->normalizePolyline($polyline);
        $routeHash = hash('sha256', (string) json_encode($normalizedPolyline));
        $freshKey = "traffic:fresh:{$routeHash}";

        $cached = Cache::get($freshKey);
        if (is_array($cached)) {
            return $cached + [
                'status_code' => 200,
                'is_available' => true,
                'is_cached' => true,
                'message' => 'Kondisi lalu lintas berhasil dimuat.',
            ];
        }

        $trafficData = $this->fetchFromProviderSafely($lat, $lng, $normalizedPolyline);

        if ($trafficData !== null) {
            $segments = $trafficData['segments'] ?? [];
            $overallStatus = $this->resolveOverallStatus($trafficData['overall_status'] ?? null, $segments);
            $congestionAlert = $overallStatus === TrafficLevel::Padat->value;
            $recordedAt = $trafficData['recorded_at'] ?? CarbonImmutable::now('UTC')->toIso8601String();
            $providerName = (string) ($trafficData['provider'] ?? $this->provider->name());

            $this->persistTrafficCondition($routeHash, $overallStatus, $congestionAlert, $segments, $providerName, $recordedAt);

            $payload = [
                'overall_status' => $overallStatus,
                'congestion_alert' => $congestionAlert,
                'suggest_alternative_route' => $congestionAlert,
                'voice_alert' => $this->buildVoiceAlert($overallStatus),
                'segments' => $segments,
                'provider' => $providerName,
                'recorded_at' => $recordedAt,
            ];

            $cacheTtl = max(1, (int) config('weather.traffic.cache_ttl_seconds', 120));
            Cache::put($freshKey, $payload, $cacheTtl);

            return $payload + [
                'status_code' => 200,
                'is_available' => true,
                'is_cached' => false,
                'message' => 'Kondisi lalu lintas berhasil dimuat.',
            ];
        }

        return [
            'status_code' => 200,
            'is_available' => false,
            'is_cached' => false,
            'overall_status' => null,
            'congestion_alert' => false,
            'suggest_alternative_route' => false,
            'voice_alert' => 'Visibilitas lalu lintas real-time sedang tidak tersedia.',
            'segments' => [],
            'provider' => $this->provider->name(),
            'recorded_at' => null,
            'message' => 'Visibilitas lalu lintas real-time sedang tidak tersedia',
        ];
    }

    /**
     * Call the external traffic provider without letting exceptions cause a 500 response.
     *
     * @param  array<int, array{lat: float, lng: float}>  $polyline
     * @return array<string, mixed>|null
     */
    private function fetchFromProviderSafely(float $lat, float $lng, array $polyline): ?array
    {
        try {
            return $this->provider->fetchRouteTraffic($lat, $lng, $polyline);
        } catch (Throwable $exception) {
            Log::warning('Traffic provider failed.', [
                'provider' => $this->provider->name(),
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Persist a traffic condition snapshot keyed only by route hash.
     *
     * @param  array<int, array<string, mixed>>  $segments
     */
    private function persistTrafficCondition(
        string $routeHash,
        string $overallStatus,
        bool $congestionAlert,
        array $segments,
        string $provider,
        string $recordedAt,
    ): void {
        try {
            TrafficCondition::query()->create([
                'route_hash' => $routeHash,
                'overall_status' => $overallStatus,
                'congestion_alert' => $congestionAlert,
                'segments' => $segments,
                'provider' => $provider,
                'recorded_at' => $recordedAt,
            ]);
        } catch (Throwable $exception) {
            Log::warning('Failed to persist traffic condition snapshot.', [
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<int, array{lat: float|int|string, lng: float|int|string}>  $polyline
     * @return array<int, array{lat: float, lng: float}>
     */
    private function normalizePolyline(array $polyline): array
    {
        return array_values(array_map(static fn (array $point): array => [
            'lat' => round((float) $point['lat'], 5),
            'lng' => round((float) $point['lng'], 5),
        ], $polyline));
    }

    /**
     * Determine overall route congestion status from segments or provider summary.
     *
     * @param  array<int, array<string, mixed>>  $segments
     */
    private function resolveOverallStatus(?string $providerOverall, array $segments): string
    {
        $hasSedang = false;

        foreach ($segments as $segment) {
            $status = $segment['status'] ?? null;
            if ($status === TrafficLevel::Padat->value) {
                return TrafficLevel::Padat->value;
            }
            if ($status === TrafficLevel::Sedang->value) {
                $hasSedang = true;
            }
        }

        if ($hasSedang) {
            return TrafficLevel::Sedang->value;
        }

        if (in_array($providerOverall, [TrafficLevel::Lancar->value, TrafficLevel::Sedang->value, TrafficLevel::Padat->value], true)) {
            return $providerOverall;
        }

        return TrafficLevel::Lancar->value;
    }

    private function buildVoiceAlert(string $overallStatus): string
    {
        return match ($overallStatus) {
            TrafficLevel::Padat->value => 'Jalur di depan padat. Disarankan menggunakan rute alternatif.',
            TrafficLevel::Sedang->value => 'Lalu lintas di jalur Anda terpantau sedang. Tetap waspada.',
            default => 'Lalu lintas di jalur Anda terpantau lancar.',
        };
    }
}
