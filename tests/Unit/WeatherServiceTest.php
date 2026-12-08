<?php

namespace Tests\Unit;

use App\Services\WeatherService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherServiceTest extends TestCase
{
    public function test_weather_service_fetches_and_caches_open_meteo_data(): void
    {
        Cache::flush();

        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m'       => 30.4,
                    'relative_humidity_2m' => 72,
                    'wind_speed_10m'       => 14.2,
                    'weather_code'         => 2,
                ],
            ], 200),
        ]);

        $service = app(WeatherService::class);

        $first = $service->getCurrentWeather(-6.10389, 106.882778);
        $second = $service->getCurrentWeather(-6.10389, 106.882778);

        $this->assertNotNull($first);
        $this->assertEquals(30.4, $first['temperature']);
        $this->assertEquals(72, $first['humidity']);
        $this->assertEquals(14.2, $first['wind_speed']);
        $this->assertEquals('Partly Cloudy', $first['condition']);
        $this->assertEquals($first, $second);

        Http::assertSentCount(1);
    }

    public function test_weather_service_returns_null_gracefully_on_api_failure(): void
    {
        Cache::flush();

        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([], 500),
        ]);

        $service = app(WeatherService::class);
        $result = $service->getCurrentWeather(1.2644, 103.84);

        $this->assertNull($result);
    }
}
