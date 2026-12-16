<?php

namespace Modules\Weather\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Weather\Contracts\TrafficProviderInterface;
use Modules\Weather\Contracts\WeatherProviderInterface;
use Modules\Weather\Services\Providers\GoogleMapsTrafficProvider;
use Modules\Weather\Services\Providers\MockTrafficProvider;
use Modules\Weather\Services\Providers\OpenWeatherMapProvider;
use Nwidart\Modules\Support\ModuleServiceProvider;

class WeatherServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Weather';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'weather';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    // protected array $commands = [];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /**
     * Register module services and provider bindings.
     */
    public function register(): void
    {
        parent::register();

        $this->app->bind(WeatherProviderInterface::class, function ($app): WeatherProviderInterface {
            return match (config('weather.weather.provider', 'openweathermap')) {
                'openweathermap' => $app->make(OpenWeatherMapProvider::class),
                default => $app->make(OpenWeatherMapProvider::class),
            };
        });

        $this->app->bind(TrafficProviderInterface::class, function ($app): TrafficProviderInterface {
            return match (config('weather.traffic.provider', 'mock')) {
                'google', 'google_maps' => $app->make(GoogleMapsTrafficProvider::class),
                'mock' => $app->make(MockTrafficProvider::class),
                default => $app->make(MockTrafficProvider::class),
            };
        });
    }

    /**
     * Health indicators to register with nwidart/laravel-actuator.
     * Each one is registered as "module:weather:{key}".
     *
     * @var array<string, class-string|array{0: class-string, 1?: array<string, mixed>}>
     */
    // protected array $healthIndicators = [];

    /**
     * Define module schedules.
     *
     * @param  Schedule  $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }
}
