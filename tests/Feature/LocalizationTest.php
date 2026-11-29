<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Clear any lingering session
        session()->flush();
    }

    public function test_default_locale_is_indonesian(): void
    {
        $user = User::where('role', User::ROLE_ADMIN)->first() ?? User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dasbor');
        $response->assertSee('Total Pengiriman');
    }

    public function test_locale_switcher_route_switches_to_english(): void
    {
        $response = $this->get('/locale/en');
        $response->assertRedirect();
        $response->assertSessionHas('locale', 'en');
        $response->assertCookie('cargo_locale', 'en');
    }

    public function test_locale_switcher_route_switches_to_indonesian(): void
    {
        $response = $this->get('/locale/id');
        $response->assertRedirect();
        $response->assertSessionHas('locale', 'id');
        $response->assertCookie('cargo_locale', 'id');
    }

    public function test_invalid_locale_falls_back_safely(): void
    {
        $response = $this->get('/locale/de');
        $response->assertRedirect();
        $response->assertSessionHas('locale', 'id');
    }

    public function test_dashboard_displays_english_when_locale_is_en(): void
    {
        $user = User::where('role', User::ROLE_ADMIN)->first() ?? User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($user)->withSession(['locale' => 'en'])->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard');
        $response->assertSee('Total Shipments');
        $response->assertSee('View Reports');
    }
}
