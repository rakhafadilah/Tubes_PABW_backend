<?php

namespace Modules\Weather\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrafficStatusResource extends JsonResource
{
    /**
     * Transform the route traffic status payload into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'is_available' => (bool) ($this->resource['is_available'] ?? false),
            'is_cached' => (bool) ($this->resource['is_cached'] ?? false),
            'overall_status' => $this->resource['overall_status'] ?? null,
            'congestion_alert' => (bool) ($this->resource['congestion_alert'] ?? false),
            'suggest_alternative_route' => (bool) ($this->resource['suggest_alternative_route'] ?? false),
            'voice_alert' => $this->resource['voice_alert'] ?? null,
            'segments' => $this->resource['segments'] ?? [],
            'provider' => $this->resource['provider'] ?? null,
            'recorded_at' => $this->resource['recorded_at'] ?? null,
            'message' => (string) ($this->resource['message'] ?? ''),
        ];
    }
}
