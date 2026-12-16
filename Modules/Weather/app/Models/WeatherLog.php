<?php

namespace Modules\Weather\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Weather\Enums\WeatherSeverity;

#[Fillable([
    'lat_rounded',
    'lng_rounded',
    'temperature',
    'humidity',
    'wind_speed',
    'rainfall',
    'weather_code',
    'condition',
    'condition_label',
    'is_rain',
    'severity',
    'provider',
    'observed_at',
])]
class WeatherLog extends Model
{
    /**
     * Default attribute values for newly instantiated weather logs.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'rainfall' => 0,
        'is_rain' => false,
        'severity' => WeatherSeverity::Normal->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lat_rounded' => 'float',
            'lng_rounded' => 'float',
            'temperature' => 'float',
            'humidity' => 'integer',
            'wind_speed' => 'float',
            'rainfall' => 'float',
            'weather_code' => 'integer',
            'is_rain' => 'boolean',
            'severity' => WeatherSeverity::class,
            'observed_at' => 'datetime',
        ];
    }

    /**
     * Get the weather alerts triggered from this log snapshot.
     *
     * @return HasMany<WeatherAlert, $this>
     */
    public function alerts(): HasMany
    {
        return $this->hasMany(WeatherAlert::class, 'weather_log_id');
    }
}
