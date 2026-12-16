<?php

namespace Modules\Weather\Services;

use Modules\Weather\Enums\WeatherSeverity;

class WeatherAlertEvaluator
{
    /**
     * Evaluate normalized weather metrics against configured safety thresholds.
     *
     * @param  array<string, mixed>  $weatherData
     * @return array{
     *     severity: WeatherSeverity,
     *     is_severe: bool,
     *     alert_type: string,
     *     title: string,
     *     message: string,
     *     voice_alert: string,
     * }
     */
    public function evaluate(array $weatherData): array
    {
        $heavyRainThreshold = (float) config('weather.thresholds.heavy_rain_mm_per_hour', 10.0);
        $moderateRainThreshold = (float) config('weather.thresholds.moderate_rain_mm_per_hour', 2.5);
        $strongWindThreshold = (float) config('weather.thresholds.strong_wind_kmh', 40.0);
        $moderateWindThreshold = (float) config('weather.thresholds.moderate_wind_kmh', 25.0);
        $thunderstormCodes = array_map('intval', (array) config('weather.thresholds.thunderstorm_codes', []));

        $rainfall = (float) ($weatherData['rainfall'] ?? 0.0);
        $windSpeed = (float) ($weatherData['wind_speed'] ?? 0.0);
        $weatherCode = isset($weatherData['weather_code']) ? (int) $weatherData['weather_code'] : null;
        $condition = (string) ($weatherData['condition'] ?? 'clear');
        $isRain = (bool) ($weatherData['is_rain'] ?? false);

        $isThunderstorm = ($weatherCode !== null && in_array($weatherCode, $thunderstormCodes, true))
            || $condition === 'thunderstorm';
        $isHeavyRain = $rainfall >= $heavyRainThreshold || $condition === 'heavy_rain';
        $isStrongWind = $windSpeed >= $strongWindThreshold;

        $severeReasons = [];
        if ($isThunderstorm) {
            $severeReasons[] = 'badai petir';
        }
        if ($isHeavyRain) {
            $severeReasons[] = 'hujan lebat';
        }
        if ($isStrongWind) {
            $severeReasons[] = sprintf('angin kencang %.0f km/jam', $windSpeed);
        }

        if ($severeReasons !== []) {
            $alertType = match (true) {
                count($severeReasons) > 1 => 'severe_weather',
                $isThunderstorm => 'thunderstorm',
                $isHeavyRain => 'heavy_rain',
                default => 'strong_wind',
            };

            $reasonText = implode(' dan ', $severeReasons);

            return [
                'severity' => WeatherSeverity::Severe,
                'is_severe' => true,
                'alert_type' => $alertType,
                'title' => 'Peringatan Cuaca Buruk',
                'message' => "Terdeteksi {$reasonText} di sekitar lokasi Anda. Segera kurangi kecepatan dan cari tempat berteduh.",
                'voice_alert' => "Peringatan cuaca buruk: {$reasonText}. Segera cari tempat berteduh.",
            ];
        }

        $isModerate = $isRain
            || $rainfall >= $moderateRainThreshold
            || $windSpeed >= $moderateWindThreshold;

        if ($isModerate) {
            return [
                'severity' => WeatherSeverity::Moderate,
                'is_severe' => false,
                'alert_type' => 'moderate_weather',
                'title' => 'Waspada Kondisi Cuaca',
                'message' => 'Cuaca kurang bersahabat untuk bersepeda. Gunakan perlengkapan hujan dan tetap berhati-hati.',
                'voice_alert' => 'Cuaca cukup berisiko. Tetap waspada dan berhati-hati saat bersepeda.',
            ];
        }

        return [
            'severity' => WeatherSeverity::Normal,
            'is_severe' => false,
            'alert_type' => 'normal',
            'title' => 'Cuaca Aman',
            'message' => 'Kondisi cuaca terpantau aman untuk bersepeda.',
            'voice_alert' => 'Kondisi cuaca aman untuk bersepeda.',
        ];
    }
}
