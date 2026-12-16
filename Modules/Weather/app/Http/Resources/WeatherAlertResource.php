<?php

namespace Modules\Weather\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Weather\Enums\WeatherSeverity;

class WeatherAlertResource extends JsonResource
{
    /**
     * Transform the weather alert model into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'weather_log_id' => $this->weather_log_id,
            'severity' => $this->severity instanceof WeatherSeverity
                ? $this->severity->value
                : $this->severity,
            'alert_type' => $this->alert_type,
            'title' => $this->title,
            'message' => $this->message,
            'voice_text' => $this->voice_text,
            'lat_rounded' => $this->lat_rounded !== null ? (float) $this->lat_rounded : null,
            'lng_rounded' => $this->lng_rounded !== null ? (float) $this->lng_rounded : null,
            'is_read' => (bool) $this->is_read,
            'read_at' => $this->read_at?->toISOString(),
            'triggered_at' => $this->triggered_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
