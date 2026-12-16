<?php

namespace Modules\Weather\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Modules\Weather\Contracts\TrafficProviderInterface;
use Modules\Weather\Enums\TrafficLevel;
use Tests\TestCase;

class TrafficApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Route::has('traffic.status')) {
            Route::middleware('api')
                ->prefix('api')
                ->group(module_path('Weather', '/routes/api.php'));
        }

        config([
            'weather.traffic.provider' => 'mock',
            'weather.traffic.max_polyline_points' => 100,
        ]);

        Cache::flush();
        Http::preventStrayRequests();
    }

    public function test_guests_and_admins_cannot_access_traffic_status_endpoint(): void
    {
        $payload = [
            'lat' => -6.9175,
            'lng' => 107.6191,
            'polyline' => [
                ['lat' => -6.9175, 'lng' => 107.6191],
                ['lat' => -6.9025, 'lng' => 107.6188],
            ],
        ];

        $this->postJson('/api/traffic/status', $payload)->assertUnauthorized();

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson('/api/traffic/status', $payload)->assertForbidden();
    }

    public function test_default_mock_provider_returns_valid_segment_statuses_and_colors(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/traffic/status', [
            'lat' => -6.9175,
            'lng' => 107.6191,
            'polyline' => [
                ['lat' => -6.9175, 'lng' => 107.6191],
                ['lat' => -6.9025, 'lng' => 107.6188],
                ['lat' => -6.8915, 'lng' => 107.6107],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.is_available', true)
            ->assertJsonPath('data.provider', 'mock')
            ->assertJsonCount(2, 'data.segments');

        $this->assertContains($response->json('data.overall_status'), ['lancar', 'sedang', 'padat']);
        $this->assertContains($response->json('data.segments.0.color'), ['green', 'yellow', 'red']);
    }

    public function test_traffic_status_returns_lancar_without_congestion_alert(): void
    {
        $this->assertTrafficLevelResponse(TrafficLevel::Lancar->value, 'green', 35.0, false);
    }

    public function test_traffic_status_returns_sedang_without_congestion_alert(): void
    {
        $this->assertTrafficLevelResponse(TrafficLevel::Sedang->value, 'yellow', 20.0, false);
    }

    public function test_traffic_status_returns_padat_with_congestion_alert(): void
    {
        $this->assertTrafficLevelResponse(TrafficLevel::Padat->value, 'red', 8.0, true);
    }

    public function test_polyline_exceeding_100_points_returns_422_validation_error(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $polyline = [];
        for ($i = 0; $i < 101; $i++) {
            $polyline[] = [
                'lat' => -6.9000 + ($i * 0.0001),
                'lng' => 107.6000 + ($i * 0.0001),
            ];
        }

        $response = $this->postJson('/api/traffic/status', [
            'lat' => -6.9175,
            'lng' => 107.6191,
            'polyline' => $polyline,
        ]);

        $response->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['polyline']])
            ->assertJsonValidationErrors(['polyline']);
    }

    public function test_traffic_provider_failure_returns_200_with_is_available_false(): void
    {
        config([
            'weather.traffic.provider' => 'google_maps',
            'weather.traffic.api_key' => 'test-google-key',
        ]);

        Http::fake([
            'routes.googleapis.com/*' => Http::response([], 500),
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/traffic/status', [
            'lat' => -6.9175,
            'lng' => 107.6191,
            'polyline' => [
                ['lat' => -6.9175, 'lng' => 107.6191],
                ['lat' => -6.9025, 'lng' => 107.6188],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.is_available', false)
            ->assertJsonPath('data.congestion_alert', false)
            ->assertJsonPath('data.segments', [])
            ->assertJsonPath('data.message', 'Visibilitas lalu lintas real-time sedang tidak tersedia');
    }

    private function assertTrafficLevelResponse(
        string $level,
        string $color,
        float $speed,
        bool $expectedAlert,
    ): void {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->app->instance(TrafficProviderInterface::class, new class($level, $color, $speed) implements TrafficProviderInterface
        {
            public function __construct(
                private readonly string $level,
                private readonly string $color,
                private readonly float $speed,
            ) {}

            public function fetchRouteTraffic(float $lat, float $lng, array $polyline): ?array
            {
                return [
                    'overall_status' => $this->level,
                    'segments' => [
                        [
                            'start' => $polyline[0],
                            'end' => $polyline[1],
                            'status' => $this->level,
                            'color' => $this->color,
                            'speed_kmh' => $this->speed,
                        ],
                    ],
                    'provider' => $this->name(),
                    'recorded_at' => CarbonImmutable::now('UTC')->toIso8601String(),
                ];
            }

            public function name(): string
            {
                return 'fake_traffic';
            }
        });

        $response = $this->postJson('/api/traffic/status', [
            'lat' => -6.9175,
            'lng' => 107.6191,
            'polyline' => [
                ['lat' => -6.9175, 'lng' => 107.6191],
                ['lat' => -6.9025, 'lng' => 107.6188],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.is_available', true)
            ->assertJsonPath('data.overall_status', $level)
            ->assertJsonPath('data.congestion_alert', $expectedAlert)
            ->assertJsonPath('data.suggest_alternative_route', $expectedAlert)
            ->assertJsonPath('data.segments.0.status', $level)
            ->assertJsonPath('data.segments.0.color', $color);
    }
}
