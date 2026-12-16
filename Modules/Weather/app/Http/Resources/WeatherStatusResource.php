<?php

namespace Modules\Weather\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WeatherStatusResource extends JsonResource
{
    /**
     * Transform the weather status payload into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'is_available' => (bool) ($this->resource['is_available'] ?? false),
            'is_cached' => (bool) ($this->resource['is_cached'] ?? false),
            'temperature' => $this->resource['temperature'] !== null ? (float) $this->resource['temperature'] : null,
            'humidity' => $this->resource['humidity'] !== null ? (int) $this->resource['humidity'] : null,
            'wind_speed' => $this->resource['wind_speed'] !== null ? (float) $this->resource['wind_speed'] : null,
            'rainfall' => $this->resource['rainfall'] !== null ? (float) $this->resource['rainfall'] : null,
            'weather_code' => $this->resource['weather_code'] !== null ? (int) $this->resource['weather_code'] : null,
            'condition' => $this->resource['condition'] ?? null,
            'condition_label' => $this->resource['condition_label'] ?? null,
            'is_rain' => (bool) ($this->resource['is_rain'] ?? false),
            'is_severe' => (bool) ($this->resource['is_severe'] ?? false),
            'alert_triggered' => (bool) ($this->resource['alert_triggered'] ?? false),
            'severity' => $this->resource['severity'] ?? null,
            'voice_alert' => $this->resource['voice_alert'] ?? null,
            'provider' => $this->resource['provider'] ?? null,
            'observed_at' => $this->resource['observed_at'] ?? null,
            'message' => (string) ($this->resource['message'] ?? ''),
        ];
    }
}
