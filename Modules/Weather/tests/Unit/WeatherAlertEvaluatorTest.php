<?php

namespace Modules\Weather\Tests\Unit;

use Modules\Weather\Enums\WeatherSeverity;
use Modules\Weather\Services\WeatherAlertEvaluator;
use Tests\TestCase;

class WeatherAlertEvaluatorTest extends TestCase
{
    private WeatherAlertEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->evaluator = app(WeatherAlertEvaluator::class);
    }

    public function test_it_evaluates_normal_weather_as_normal_severity(): void
    {
        $result = $this->evaluator->evaluate([
            'temperature' => 27.5,
            'humidity' => 65,
            'wind_speed' => 12.0,
            'rainfall' => 0.0,
            'weather_code' => 800,
            'condition' => 'clear',
            'is_rain' => false,
        ]);

        $this->assertSame(WeatherSeverity::Normal, $result['severity']);
        $this->assertFalse($result['is_severe']);
        $this->assertSame('normal', $result['alert_type']);
        $this->assertNotEmpty($result['voice_alert']);
    }

    public function test_it_triggers_severe_alert_when_rainfall_reaches_threshold(): void
    {
        $belowThreshold = $this->evaluator->evaluate([
            'wind_speed' => 10.0,
            'rainfall' => 9.9,
            'weather_code' => 501,
            'condition' => 'rain',
            'is_rain' => true,
        ]);

        $this->assertSame(WeatherSeverity::Moderate, $belowThreshold['severity']);
        $this->assertFalse($belowThreshold['is_severe']);

        $atThreshold = $this->evaluator->evaluate([
            'wind_speed' => 10.0,
            'rainfall' => 10.0,
            'weather_code' => 501,
            'condition' => 'rain',
            'is_rain' => true,
        ]);

        $this->assertSame(WeatherSeverity::Severe, $atThreshold['severity']);
        $this->assertTrue($atThreshold['is_severe']);
        $this->assertSame('heavy_rain', $atThreshold['alert_type']);
        $this->assertStringContainsString('hujan lebat', strtolower($atThreshold['voice_alert']));
    }

    public function test_it_triggers_severe_alert_when_wind_speed_reaches_threshold(): void
    {
        $belowThreshold = $this->evaluator->evaluate([
            'wind_speed' => 39.9,
            'rainfall' => 0.0,
            'weather_code' => 801,
            'condition' => 'clouds',
            'is_rain' => false,
        ]);

        $this->assertSame(WeatherSeverity::Moderate, $belowThreshold['severity']);
        $this->assertFalse($belowThreshold['is_severe']);

        $atThreshold = $this->evaluator->evaluate([
            'wind_speed' => 40.0,
            'rainfall' => 0.0,
            'weather_code' => 801,
            'condition' => 'clouds',
            'is_rain' => false,
        ]);

        $this->assertSame(WeatherSeverity::Severe, $atThreshold['severity']);
        $this->assertTrue($atThreshold['is_severe']);
        $this->assertSame('strong_wind', $atThreshold['alert_type']);
        $this->assertStringContainsString('angin kencang', strtolower($atThreshold['voice_alert']));
    }

    public function test_it_triggers_severe_alert_for_thunderstorm_codes(): void
    {
        $result = $this->evaluator->evaluate([
            'wind_speed' => 18.0,
            'rainfall' => 4.0,
            'weather_code' => 211,
            'condition' => 'thunderstorm',
            'is_rain' => true,
        ]);

        $this->assertSame(WeatherSeverity::Severe, $result['severity']);
        $this->assertTrue($result['is_severe']);
        $this->assertSame('thunderstorm', $result['alert_type']);
        $this->assertStringContainsString('badai petir', strtolower($result['voice_alert']));
    }
}
