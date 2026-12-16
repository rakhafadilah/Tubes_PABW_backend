<?php

namespace Modules\Weather\Services\Providers;

use Illuminate\Support\Facades\Http;
use Modules\Weather\Contracts\TrafficProviderInterface;
use Throwable;

/**
 * Skeleton adapter for Google Maps Routes API traffic integration.
 *
 * Ready to be completed once a production TRAFFIC_API_KEY is provisioned.
 */
class GoogleMapsTrafficProvider implements TrafficProviderInterface
{
    /**
     * {@inheritDoc}
     */
    public function fetchRouteTraffic(float $lat, float $lng, array $polyline): ?array
    {
        $apiKey = (string) config('weather.traffic.api_key', '');
        $baseUrl = (string) config('weather.traffic.base_url', 'https://routes.googleapis.com/directions/v2:computeRoutes');
        $timeout = max(1, min(5, (int) config('weather.traffic.timeout_seconds', 4)));

        if ($apiKey === '' || $baseUrl === '' || count($polyline) < 2) {
            return null;
        }

        try {
            $origin = $polyline[0];
            $destination = $polyline[count($polyline) - 1];

            $response = Http::timeout($timeout)
                ->withHeaders([
                    'X-Goog-Api-Key' => $apiKey,
                    'X-Goog-FieldMask' => 'routes.travelAdvisory.speedReadingIntervals,routes.duration',
                ])
                ->post($baseUrl, [
                    'origin' => [
                        'location' => [
                            'latLng' => [
                                'latitude' => (float) $origin['lat'],
                                'longitude' => (float) $origin['lng'],
                            ],
                        ],
                    ],
                    'destination' => [
                        'location' => [
                            'latLng' => [
                                'latitude' => (float) $destination['lat'],
                                'longitude' => (float) $destination['lng'],
                            ],
                        ],
                    ],
                    'travelMode' => 'DRIVE',
                    'routingPreference' => 'TRAFFIC_AWARE',
                ]);

            if (! $response->successful()) {
                return null;
            }

            // Response parsing for speedReadingIntervals will be finalized when TRAFFIC_API_KEY is active.
            return null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function name(): string
    {
        return 'google_maps';
    }
}
