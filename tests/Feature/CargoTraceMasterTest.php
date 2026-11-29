<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Tests\TestCase;

class CargoTraceMasterTest extends TestCase
{
    protected User $admin;
    protected User $operator;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('email', 'admin@cargotrace.com')->first();
        $this->operator = User::where('email', 'operator@cargotrace.com')->first();
        $this->customer = User::where('email', 'customer@cargotrace.com')->first();
    }

    /**
     * 1. Authentication & Role-based tests
     */
    public function test_all_demo_roles_can_login_with_password123(): void
    {
        $response = $this->post('/login', [
            'email'    => 'admin@cargotrace.com',
            'password' => 'password123',
        ]);
        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->admin);

        auth()->logout();

        $response = $this->post('/login', [
            'email'    => 'operator@cargotrace.com',
            'password' => 'password123',
        ]);
        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->operator);

        auth()->logout();

        $response = $this->post('/login', [
            'email'    => 'customer@cargotrace.com',
            'password' => 'password123',
        ]);
        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->customer);
    }

    /**
     * 2. Dashboard accessibility & dynamic metrics
     */
    public function test_dashboard_displays_real_metrics_from_database(): void
    {
        $response = $this->actingAs($this->admin)->withSession(['locale' => 'en'])->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Global Operations Dashboard');
        $response->assertSee('Total Shipments');
        $response->assertSee('CT-JKT-1001');

        $responseId = $this->actingAs($this->admin)->withSession(['locale' => 'id'])->get('/dashboard');
        $responseId->assertStatus(200);
        $responseId->assertSee('Total Pengiriman');
    }

    /**
     * 3. Customer Authorization: cannot see other customers' private data
     */
    public function test_customer_can_only_view_own_shipment(): void
    {
        $otherCustomer = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
        ]);

        $shipment = Shipment::first();
        $shipment->user_id = $this->customer->id;
        $shipment->save();

        // Acting as other customer -> 403 Forbidden
        $response = $this->actingAs($otherCustomer)->get('/shipments/' . $shipment->id);
        $response->assertStatus(403);

        // Acting as owner customer -> 200 OK
        $response = $this->actingAs($this->customer)->get('/shipments/' . $shipment->id);
        $response->assertStatus(200);
    }

    /**
     * 4. Shipment Creation & Unique Tracking validation
     */
    public function test_operator_can_create_new_shipment_with_tracking_number(): void
    {
        $origin = Location::first();
        $dest = Location::where('id', '!=', $origin->id)->first();
        $carrier = Carrier::first();

        $newTracking = 'CT-TEST-' . rand(1000, 9999);

        $response = $this->actingAs($this->operator)->post('/shipments', [
            'tracking_number'    => $newTracking,
            'origin_id'          => $origin->id,
            'destination_id'     => $dest->id,
            'carrier_id'         => $carrier->id,
            'sender_name'        => 'Test Sender Corp',
            'receiver_name'      => 'Test Receiver Ltd',
            'transport_mode'     => 'sea',
            'cargo_type'         => 'Industrial Valves',
            'weight_kg'          => 1200,
            'quantity'           => 10,
            'status'             => 'confirmed',
            'shipping_date'      => now()->format('Y-m-d H:i:s'),
            'estimated_delivery' => now()->addDays(7)->format('Y-m-d H:i:s'),
        ]);

        $this->assertDatabaseHas('shipments', ['tracking_number' => $newTracking]);
        $response->assertRedirect();

        // Clean up test shipment to prevent test pollution
        Shipment::where('tracking_number', $newTracking)->forceDelete();
    }

    /**
     * 5. Tracking Event Addition & Shipment Status Update
     */
    public function test_adding_tracking_event_updates_shipment_status_and_coordinates(): void
    {
        $shipment = Shipment::where('status', '!=', Shipment::STATUS_DELIVERED)->first();
        $shipment->estimated_delivery = now()->addDay();
        $shipment->save();

        $response = $this->actingAs($this->operator)->post("/shipments/{$shipment->id}/tracking", [
            'status'        => 'in_transit',
            'title'         => 'Departed Waypoint Hub',
            'location_name' => 'Strait of Malacca Checkpoint',
            'latitude'      => 1.250000,
            'longitude'     => 103.800000,
            'event_time'    => now()->format('Y-m-d H:i:s'),
            'description'   => 'Vessel successfully traversed checkpoint coordinates.',
        ]);

        $response->assertRedirect();
        $shipment->refresh();

        $this->assertEquals('in_transit', $shipment->status);
        $this->assertFalse($shipment->is_delayed);
        $this->assertEquals(1.250000, $shipment->current_lat);
        $this->assertEquals('Strait of Malacca Checkpoint', $shipment->current_location_name);
    }

    /**
     * 6. Public Tracking Search
     */
    public function test_tracking_search_finds_active_shipment(): void
    {
        $shipment = Shipment::first();

        $response = $this->get('/track?q=' . $shipment->tracking_number);
        $response->assertStatus(200);
        $response->assertSee($shipment->tracking_number);
    }

    /**
     * 7. REST API Authentication & Data Access
     */
    public function test_rest_api_login_and_shipments_access(): void
    {
        // Login API
        $response = $this->postJson('/api/auth/login', [
            'email'    => 'admin@cargotrace.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $token = $response->json('data.token');
        $this->assertNotEmpty($token);

        // Fetch Shipments with Bearer Token
        $apiResp = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/shipments');

        $apiResp->assertStatus(200);
        $apiResp->assertJsonStructure([
            'status',
            'data' => [
                'data' => [
                    '*' => ['id', 'tracking_number', 'status']
                ]
            ]
        ]);
    }
}
