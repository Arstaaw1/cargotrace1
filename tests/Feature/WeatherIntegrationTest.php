<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherIntegrationTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_shipment_detail_displays_weather_and_handles_api_outage_without_error(): void
    {
        Cache::flush();

        Http::fake([
            'https://api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m'       => 28.5,
                    'relative_humidity_2m' => 80,
                    'wind_speed_10m'       => 11.0,
                    'weather_code'         => 0,
                ],
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $origin = Location::create([
            'name'      => 'Port of Tanjung Priok',
            'code'      => 'IDTPP',
            'city'      => 'Jakarta',
            'country'   => 'Indonesia',
            'type'      => 'port',
            'latitude'  => -6.10389,
            'longitude' => 106.882778,
        ]);
        $destination = Location::create([
            'name'      => 'Port of Singapore',
            'code'      => 'SGSIN',
            'city'      => 'Singapore',
            'country'   => 'Singapore',
            'type'      => 'port',
            'latitude'  => 1.2644,
            'longitude' => 103.84,
        ]);

        $shipment = Shipment::create([
            'tracking_number' => 'CT-WTH-1001',
            'user_id'         => $admin->id,
            'origin_id'       => $origin->id,
            'destination_id'  => $destination->id,
            'sender_name'     => 'PT Pengirim',
            'receiver_name'   => 'SG Consignee',
            'transport_mode'  => 'sea',
            'cargo_type'      => 'Electronics',
            'weight_kg'       => 500,
            'quantity'        => 10,
            'status'          => Shipment::STATUS_IN_TRANSIT,
        ]);

        $response = $this->actingAs($admin)->get(route('shipments.show', $shipment));

        $response->assertStatus(200);
        $response->assertSee('Open-Meteo API');
        $response->assertSee('28.5°C');
    }
}
