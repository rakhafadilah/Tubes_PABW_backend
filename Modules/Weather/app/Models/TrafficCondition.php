<?php

namespace Modules\Weather\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Modules\Weather\Enums\TrafficLevel;

#[Fillable([
    'route_hash',
    'overall_status',
    'congestion_alert',
    'segments',
    'provider',
    'recorded_at',
])]
class TrafficCondition extends Model
{
    /**
     * Default attribute values for newly instantiated traffic conditions.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'overall_status' => TrafficLevel::Lancar->value,
        'congestion_alert' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'overall_status' => TrafficLevel::class,
            'congestion_alert' => 'boolean',
            'segments' => 'array',
            'recorded_at' => 'datetime',
        ];
    }
}
