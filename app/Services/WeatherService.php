<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    private const API_URL = 'https://api.open-meteo.com/v1/forecast';
    private const CACHE_TTL_MINUTES = 30;

    /**
     * Fetch current weather conditions for a coordinate pair via Open-Meteo API.
     * Returns null gracefully when coordinates are missing or the external API is unavailable.
     */
    public function getCurrentWeather(?float $latitude, ?float $longitude): ?array
    {
        if ($latitude === null || $longitude === null) {
            return null;
        }

        $cacheKey = sprintf('weather_open_meteo_%.3f_%.3f', $latitude, $longitude);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::timeout(4)->get(self::API_URL, [
                'latitude'  => $latitude,
                'longitude' => $longitude,
                'current'   => 'temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code',
                'timezone'  => 'auto',
            ]);

            if (!$response->successful()) {
                return null;
            }

            $current = $response->json('current');
            if (!is_array($current) || !array_key_exists('temperature_2m', $current)) {
                return null;
            }

            $code = isset($current['weather_code']) ? (int) $current['weather_code'] : null;
            $meta = $this->describeWeatherCode($code);

            $weather = [
                'temperature'  => $current['temperature_2m'],
                'humidity'     => $current['relative_humidity_2m'] ?? null,
                'wind_speed'   => $current['wind_speed_10m'] ?? null,
                'weather_code' => $code,
                'condition'    => $meta['label'],
                'icon'         => $meta['icon'],
            ];

            Cache::put($cacheKey, $weather, now()->addMinutes(self::CACHE_TTL_MINUTES));

            return $weather;
        } catch (\Throwable $e) {
            Log::warning('Open-Meteo weather lookup failed.', [
                'latitude'  => $latitude,
                'longitude' => $longitude,
                'error'     => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Map WMO weather interpretation codes to a readable label and icon.
     */
    private function describeWeatherCode(?int $code): array
    {
        return match (true) {
            $code === 0 => ['label' => 'Clear Sky', 'icon' => '☀️'],
            in_array($code, [1, 2, 3], true) => ['label' => 'Partly Cloudy', 'icon' => '⛅'],
            in_array($code, [45, 48], true) => ['label' => 'Foggy', 'icon' => '🌫️'],
            in_array($code, [51, 53, 55, 56, 57], true) => ['label' => 'Drizzle', 'icon' => '🌦️'],
            in_array($code, [61, 63, 65, 66, 67, 80, 81, 82], true) => ['label' => 'Rain', 'icon' => '🌧️'],
            in_array($code, [71, 73, 75, 77, 85, 86], true) => ['label' => 'Snow', 'icon' => '❄️'],
            in_array($code, [95, 96, 99], true) => ['label' => 'Thunderstorm', 'icon' => '⛈️'],
            default => ['label' => 'Fair', 'icon' => '🌤️'],
        };
    }
}
