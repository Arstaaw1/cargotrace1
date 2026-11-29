<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('CargoTrace');
    }

    public function test_admin_can_authenticate(): void
    {
        $response = $this->post('/login', [
            'email'    => 'admin@cargotrace.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
        $this->assertTrue(auth()->user()->isAdmin());
    }

    public function test_operator_can_authenticate(): void
    {
        $response = $this->post('/login', [
            'email'    => 'operator@cargotrace.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
        $this->assertTrue(auth()->user()->isOperator());
    }

    public function test_customer_can_authenticate(): void
    {
        $response = $this->post('/login', [
            'email'    => 'customer@cargotrace.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
        $this->assertTrue(auth()->user()->isCustomer());
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $response = $this->post('/login', [
            'email'    => 'admin@cargotrace.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_api_login_returns_token_for_admin(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email'    => 'admin@cargotrace.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email', 'role'],
                    'token',
                    'token_type',
                ],
            ]);
    }
}
