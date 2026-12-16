<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;
use Nwidart\Modules\Facades\Module;

Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
Route::post('/login', [AuthController::class, 'login'])->name('auth.login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/user', [AuthController::class, 'user'])->name('auth.user');
});

if (Module::isEnabled('Routes')) {
    require base_path('Modules/Routes/routes/api.php');
}

if (Module::isEnabled('Reports')) {
    require base_path('Modules/Reports/routes/api.php');
}

if (Module::isEnabled('Weather')) {
    require base_path('Modules/Weather/routes/api.php');
}
