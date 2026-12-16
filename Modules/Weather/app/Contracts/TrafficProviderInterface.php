<?php

namespace Modules\Weather\Contracts;

interface TrafficProviderInterface
{
    /**
     * Fetch normalized traffic conditions along an active route polyline.
     *
     * Returns null when the external provider fails, times out, or is unavailable.
     *
     * @param  array<int, array{lat: float, lng: float}>  $polyline
     * @return array{
     *     overall_status: string,
     *     segments: array<int, array{
     *         start: array{lat: float, lng: float},
     *         end: array{lat: float, lng: float},
     *         status: string,
     *         color: string,
     *         speed_kmh: float,
     *     }>,
     *     provider: string,
     *     recorded_at: string,
     * }|null
     */
    public function fetchRouteTraffic(float $lat, float $lng, array $polyline): ?array;

    /**
     * Return the unique identifier name of this traffic provider.
     */
    public function name(): string;
}
