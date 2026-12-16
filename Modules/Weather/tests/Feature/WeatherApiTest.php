<?php

namespace Modules\Weather\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Modules\Weather\Enums\WeatherSeverity;
use Modules\Weather\Models\WeatherAlert;
use Modules\Weather\Notifications\WeatherAlertNotification;
use Tests\TestCase;

class WeatherApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Route::has('weather.current')) {
            Route::middleware('api')
                ->prefix('api')
                ->group(module_path('Weather', '/routes/api.php'));
        }

        config([
            'weather.weather.provider' => 'openweathermap',
            'weather.weather.api_key' => 'test-openweather-key',
            'weather.weather.cache_ttl_seconds' => 180,
            'weather.weather.fallback_cache_ttl_seconds' => 3600,
        ]);

        Cache::flush();
        Http::preventStrayRequests();
    }

    public function test_guests_cannot_access_weather_endpoints(): void
    {
        $this->getJson('/api/weather/current?lat=-6.9175&lng=107.6191')->assertUnauthorized();
        $this->getJson('/api/weather/alerts')->assertUnauthorized();
        $this->patchJson('/api/weather/alerts/1/read')->assertUnauthorized();
    }

    public function test_admin_role_is_forbidden_from_cyclist_weather_endpoints(): void
    {
        $owner = User::factory()->create();
        $alert = WeatherAlert::query()->create([
            'user_id' => $owner->id,
            'severity' => WeatherSeverity::Severe->value,
            'alert_type' => 'heavy_rain',
            'title' => 'Peringatan Cuaca Buruk',
            'message' => 'Hujan lebat terdeteksi.',
            'voice_text' => 'Peringatan cuaca buruk: hujan lebat.',
            'lat_rounded' => -6.92,
            'lng_rounded' => 107.62,
            'is_read' => false,
            'triggered_at' => now(),
        ]);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->getJson('/api/weather/current?lat=-6.9175&lng=107.6191')->assertForbidden();
        $this->getJson('/api/weather/alerts')->assertForbidden();
        $this->patchJson("/api/weather/alerts/{$alert->id}/read")->assertForbidden();
    }

    public function test_normal_weather_returns_data_without_creating_alert_or_notification(): void
    {
        Notification::fake();

        Http::fake([
            'api.openweathermap.org/*' => Http::response([
                'dt' => 1765800000,
                'main' => ['temp' => 28.4, 'humidity' => 68],
                'wind' => ['speed' => 3.0], // 10.8 km/h
                'weather' => [['id' => 800, 'main' => 'Clear']],
            ], 200),
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/weather/current?lat=-6.9175&lng=107.6191');

        $response->assertOk()
            ->assertJsonPath('data.is_available', true)
            ->assertJsonPath('data.is_cached', false)
            ->assertJsonPath('data.temperature', 28.4)
            ->assertJsonPath('data.humidity', 68)
            ->assertJsonPath('data.wind_speed', 10.8)
            ->assertJsonPath('data.condition', 'clear')
            ->assertJsonPath('data.is_severe', false)
            ->assertJsonPath('data.alert_triggered', false)
            ->assertJsonPath('data.severity', 'normal');

        $this->assertDatabaseCount('weather_alerts', 0);
        Notification::assertNothingSent();
    }

    public function test_severe_weather_creates_alert_and_sends_notification_with_15_minute_dedup(): void
    {
        Notification::fake();

        Http::fake([
            'api.openweathermap.org/*' => Http::response([
                'dt' => 1765800000,
                'main' => ['temp' => 24.0, 'humidity' => 92],
                'wind' => ['speed' => 12.5], // 45.0 km/h (>= 40 km/h)
                'rain' => ['1h' => 14.5],   // >= 10 mm/h
                'weather' => [['id' => 502, 'main' => 'Rain']],
            ], 200),
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $firstResponse = $this->getJson('/api/weather/current?lat=-6.9175&lng=107.6191');

        $firstResponse->assertOk()
            ->assertJsonPath('data.is_severe', true)
            ->assertJsonPath('data.alert_triggered', true)
            ->assertJsonPath('data.severity', 'severe')
            ->assertJsonPath('data.wind_speed', 45);

        $this->assertDatabaseCount('weather_alerts', 1);
        Notification::assertSentTo($user, WeatherAlertNotification::class);
        Notification::assertSentTimes(WeatherAlertNotification::class, 1);

        // Repeat within 15-minute cooldown window: should not create another alert or notification
        $this->travel(5)->minutes();

        $secondResponse = $this->getJson('/api/weather/current?lat=-6.9175&lng=107.6191');

        $secondResponse->assertOk()
            ->assertJsonPath('data.is_severe', true)
            ->assertJsonPath('data.alert_triggered', false);

        $this->assertDatabaseCount('weather_alerts', 1);
        Notification::assertSentTimes(WeatherAlertNotification::class, 1);
    }

    public function test_invalid_or_missing_coordinates_return_422_validation_errors(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/weather/current')
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['lat', 'lng']]);

        $this->getJson('/api/weather/current?lat=95&lng=200')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lat', 'lng']);
    }

    public function test_provider_failure_with_cached_fallback_returns_200_and_is_cached_true(): void
    {
        Http::fake([
            'api.openweathermap.org/*' => Http::sequence()
                ->push([
                    'dt' => 1765800000,
                    'main' => ['temp' => 27.0, 'humidity' => 70],
                    'wind' => ['speed' => 2.5], // 9.0 km/h
                    'weather' => [['id' => 801, 'main' => 'Clouds']],
                ], 200)
                ->push([], 500),
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/weather/current?lat=-6.9175&lng=107.6191')
            ->assertOk()
            ->assertJsonPath('data.is_cached', false);

        // Expire fresh cache (180s) while keeping fallback cache (3600s)
        $this->travel(4)->minutes();

        $fallbackResponse = $this->getJson('/api/weather/current?lat=-6.9175&lng=107.6191');

        $fallbackResponse->assertOk()
            ->assertJsonPath('data.is_available', true)
            ->assertJsonPath('data.is_cached', true)
            ->assertJsonPath('data.temperature', 27)
            ->assertJsonPath('data.message', 'Data cuaca real-time tidak tersedia');
    }

    public function test_provider_failure_without_cache_returns_503(): void
    {
        Http::fake([
            'api.openweathermap.org/*' => Http::response([], 500),
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/weather/current?lat=-6.9175&lng=107.6191');

        $response->assertStatus(503)
            ->assertJsonPath('data.is_available', false)
            ->assertJsonPath('data.is_cached', false)
            ->assertJsonPath('data.message', 'Data cuaca real-time tidak tersedia');
    }

    public function test_user_can_list_own_alerts_and_cannot_mark_another_users_alert_as_read(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownerAlert = WeatherAlert::query()->create([
            'user_id' => $owner->id,
            'severity' => WeatherSeverity::Severe->value,
            'alert_type' => 'heavy_rain',
            'title' => 'Peringatan Cuaca Buruk',
            'message' => 'Hujan lebat terdeteksi.',
            'voice_text' => 'Peringatan cuaca buruk: hujan lebat.',
            'lat_rounded' => -6.92,
            'lng_rounded' => 107.62,
            'is_read' => false,
            'triggered_at' => now(),
        ]);

        $otherAlert = WeatherAlert::query()->create([
            'user_id' => $otherUser->id,
            'severity' => WeatherSeverity::Severe->value,
            'alert_type' => 'strong_wind',
            'title' => 'Peringatan Angin Kencang',
            'message' => 'Angin kencang terdeteksi.',
            'voice_text' => 'Peringatan cuaca buruk: angin kencang.',
            'lat_rounded' => -6.90,
            'lng_rounded' => 107.60,
            'is_read' => false,
            'triggered_at' => now(),
        ]);

        Sanctum::actingAs($otherUser);
        $this->patchJson("/api/weather/alerts/{$ownerAlert->id}/read")->assertForbidden();
        $this->assertDatabaseHas('weather_alerts', [
            'id' => $ownerAlert->id,
            'is_read' => false,
        ]);

        Sanctum::actingAs($owner);
        $listResponse = $this->getJson('/api/weather/alerts')->assertOk();
        $returnedIds = collect($listResponse->json('data'))->pluck('id')->all();

        $this->assertContains($ownerAlert->id, $returnedIds);
        $this->assertNotContains($otherAlert->id, $returnedIds);

        $this->patchJson("/api/weather/alerts/{$ownerAlert->id}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        $this->assertDatabaseHas('weather_alerts', [
            'id' => $ownerAlert->id,
            'is_read' => true,
        ]);
    }
}
