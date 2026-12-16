<?php

namespace Modules\Weather\Services\Providers;

use Carbon\CarbonImmutable;
use Modules\Weather\Contracts\TrafficProviderInterface;
use Modules\Weather\Enums\TrafficLevel;

class MockTrafficProvider implements TrafficProviderInterface
{
    /**
     * {@inheritDoc}
     */
    public function fetchRouteTraffic(float $lat, float $lng, array $polyline): ?array
    {
        if (count($polyline) < 2) {
            return null;
        }

        $segments = [];
        $hasPadat = false;
        $hasSedang = false;

        $count = count($polyline);
        for ($i = 0; $i < $count - 1; $i++) {
            $start = [
                'lat' => (float) $polyline[$i]['lat'],
                'lng' => (float) $polyline[$i]['lng'],
            ];
            $end = [
                'lat' => (float) $polyline[$i + 1]['lat'],
                'lng' => (float) $polyline[$i + 1]['lng'],
            ];

            [$level, $speedKmh] = $this->determineSegmentTraffic($start, $end, $lat, $lng);

            if ($level === TrafficLevel::Padat) {
                $hasPadat = true;
            } elseif ($level === TrafficLevel::Sedang) {
                $hasSedang = true;
            }

            $segments[] = [
                'start' => $start,
                'end' => $end,
                'status' => $level->value,
                'color' => $level->color(),
                'speed_kmh' => $speedKmh,
            ];
        }

        $overall = match (true) {
            $hasPadat => TrafficLevel::Padat->value,
            $hasSedang => TrafficLevel::Sedang->value,
            default => TrafficLevel::Lancar->value,
        };

        return [
            'overall_status' => $overall,
            'segments' => $segments,
            'provider' => $this->name(),
            'recorded_at' => CarbonImmutable::now('UTC')->toIso8601String(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'mock';
    }

    /**
     * Deterministically generate realistic segment traffic from coordinates.
     *
     * @param  array{lat: float, lng: float}  $start
     * @param  array{lat: float, lng: float}  $end
     * @return array{0: TrafficLevel, 1: float}
     */
    private function determineSegmentTraffic(array $start, array $end, float $lat, float $lng): array
    {
        $seed = sprintf(
            '%.4f,%.4f->%.4f,%.4f@%.2f,%.2f',
            $start['lat'],
            $start['lng'],
            $end['lat'],
            $end['lng'],
            $lat,
            $lng
        );

        $bucket = abs(crc32($seed)) % 100;

        if ($bucket >= 80) {
            return [TrafficLevel::Padat, 8.5];
        }

        if ($bucket >= 50) {
            return [TrafficLevel::Sedang, 20.0];
        }

        return [TrafficLevel::Lancar, 36.0];
    }
}
