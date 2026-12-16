<?php

namespace Modules\Weather\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Weather\Enums\WeatherSeverity;

#[Fillable([
    'user_id',
    'weather_log_id',
    'severity',
    'alert_type',
    'title',
    'message',
    'voice_text',
    'lat_rounded',
    'lng_rounded',
    'is_read',
    'read_at',
    'triggered_at',
])]
class WeatherAlert extends Model
{
    /**
     * Default attribute values for newly instantiated weather alerts.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_read' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'severity' => WeatherSeverity::class,
            'lat_rounded' => 'float',
            'lng_rounded' => 'float',
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'triggered_at' => 'datetime',
        ];
    }

    /**
     * Get the user who received this weather alert.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the weather log snapshot associated with this alert.
     *
     * @return BelongsTo<WeatherLog, $this>
     */
    public function weatherLog(): BelongsTo
    {
        return $this->belongsTo(WeatherLog::class, 'weather_log_id');
    }
}
