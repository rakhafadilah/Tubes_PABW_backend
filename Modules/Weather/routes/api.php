<?php

use Illuminate\Support\Facades\Route;
use Modules\Weather\Http\Controllers\TrafficController;
use Modules\Weather\Http\Controllers\WeatherController;

$maxAttempts = (int) config('weather.throttle.max_attempts', 60);
$decayMinutes = (int) config('weather.throttle.decay_minutes', 1);

Route::middleware(['auth:sanctum', 'role:user', "throttle:{$maxAttempts},{$decayMinutes}"])->group(function (): void {
    Route::get('/weather/current', [WeatherController::class, 'current'])
        ->name('weather.current');

    Route::get('/weather/alerts', [WeatherController::class, 'alerts'])
        ->name('weather.alerts.index');

    Route::patch('/weather/alerts/{alert}/read', [WeatherController::class, 'markRead'])
        ->whereNumber('alert')
        ->name('weather.alerts.read');

    Route::post('/traffic/status', [TrafficController::class, 'status'])
        ->name('traffic.status');
});
