<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Tests\TestCase;

class ShipmentWebNavigationTest extends TestCase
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

    public function test_named_routes_resolve_to_web_urls_not_api(): void
    {
        $this->assertEquals(url('/shipments'), route('shipments.index'));
        $this->assertEquals(url('/shipments/create'), route('shipments.create'));
        $this->assertEquals(url('/shipments/100'), route('shipments.show', 100));
        $this->assertEquals(url('/shipments/100/edit'), route('shipments.edit', 100));
        $this->assertEquals(url('/shipments'), route('shipments.store'));
        $this->assertEquals(url('/shipments/100'), route('shipments.update', 100));
        $this->assertEquals(url('/shipments/100'), route('shipments.destroy', 100));

        // API routes must have /api/
        $this->assertEquals(url('/api/shipments'), route('api.shipments.index'));
        $this->assertEquals(url('/api/shipments/100'), route('api.shipments.show', 100));
    }

    public function test_operator_navigates_shipments_ui(): void
    {
        // 1. Index page returns HTML Blade view (test EN & ID locales)
        $indexResp = $this->actingAs($this->operator)->withSession(['locale' => 'en'])->get('/shipments');
        $indexResp->assertStatus(200);
        $indexResp->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $indexResp->assertSee('Cargo Shipments Manifest');
        $indexResp->assertDontSee('{"status":');

        $indexRespId = $this->actingAs($this->operator)->withSession(['locale' => 'id'])->get('/shipments');
        $indexRespId->assertStatus(200);
        $indexRespId->assertSee('Manifest Pengiriman Kargo');

        // Check that HTML links inside view point to /shipments, not /api/shipments
        $html = $indexResp->getContent();
        $this->assertStringContainsString('href="' . route('shipments.create') . '"', $html);
        $this->assertStringNotContainsString('href="' . url('/api/shipments') . '"', $html);

        // 2. Create page returns HTML Blade view
        $createResp = $this->actingAs($this->operator)->get('/shipments/create');
        $createResp->assertStatus(200);
        $createResp->assertSee('Daftarkan Pengiriman Kargo Baru');
        $this->assertStringContainsString('action="' . route('shipments.store') . '"', $createResp->getContent());

        // 3. Store shipment redirects to /shipments/{id} (WEB), NOT /api/shipments/{id}
        $origin = Location::first();
        $dest = Location::where('id', '!=', $origin->id)->first();
        $carrier = Carrier::first();
        $trackingNumber = 'CT-NAV-' . rand(1000, 9999);

        $storeResp = $this->actingAs($this->operator)->post('/shipments', [
            'tracking_number'    => $trackingNumber,
            'origin_id'          => $origin->id,
            'destination_id'     => $dest->id,
            'carrier_id'         => $carrier->id,
            'sender_name'        => 'Nav Test Sender',
            'receiver_name'      => 'Nav Test Receiver',
            'transport_mode'     => 'sea',
            'cargo_type'         => 'Nav Machinery',
            'weight_kg'          => 2500,
            'quantity'           => 12,
            'status'             => 'confirmed',
            'shipping_date'      => now()->format('Y-m-d H:i:s'),
            'estimated_delivery' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);

        $createdShipment = Shipment::where('tracking_number', $trackingNumber)->firstOrFail();
        $storeResp->assertRedirect(route('shipments.show', $createdShipment->id));
        $this->assertStringNotContainsString('/api/', $storeResp->headers->get('Location'));

        // 4. Show page returns HTML Blade view
        $showResp = $this->actingAs($this->operator)->get(route('shipments.show', $createdShipment->id));
        $showResp->assertStatus(200);
        $showResp->assertHeader('Content-Type', 'text/html; charset=UTF-8');
        $showResp->assertSee($trackingNumber);

        // 5. Edit page returns HTML Blade view
        $editResp = $this->actingAs($this->operator)->get(route('shipments.edit', $createdShipment->id));
        $editResp->assertStatus(200);
        $editResp->assertSee('Ubah Pengiriman');

        // 6. Update shipment redirects to /shipments/{id} (WEB)
        $updateResp = $this->actingAs($this->operator)->put(route('shipments.update', $createdShipment->id), [
            'reference_number'   => 'PO-UPDATED-99',
            'origin_id'          => $origin->id,
            'destination_id'     => $dest->id,
            'carrier_id'         => $carrier->id,
            'sender_name'        => 'Nav Test Sender',
            'receiver_name'      => 'Nav Test Receiver',
            'transport_mode'     => 'sea',
            'cargo_type'         => 'Nav Machinery Updated',
            'weight_kg'          => 2600,
            'quantity'           => 15,
            'status'             => 'in_transit',
        ]);

        $updateResp->assertRedirect(route('shipments.show', $createdShipment->id));
        $this->assertStringNotContainsString('/api/', $updateResp->headers->get('Location'));

        // 7. Delete shipment (Admin privilege) redirects to /shipments (WEB)
        $deleteResp = $this->actingAs($this->admin)->delete(route('shipments.destroy', $createdShipment->id));
        $deleteResp->assertRedirect(route('shipments.index'));
        $this->assertStringNotContainsString('/api/', $deleteResp->headers->get('Location'));

        // Force delete to avoid soft-deleted test records
        $createdShipment->forceDelete();
    }

    public function test_customer_can_only_view_own_shipment_in_web_ui(): void
    {
        $myShipment = Shipment::where('user_id', $this->customer->id)->first();
        if (!$myShipment) {
            $myShipment = Shipment::first();
            $myShipment->user_id = $this->customer->id;
            $myShipment->save();
        }

        $otherCustomer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        // Customer viewing own shipment -> 200 HTML
        $resp = $this->actingAs($this->customer)->get(route('shipments.show', $myShipment->id));
        $resp->assertStatus(200);
        $resp->assertHeader('Content-Type', 'text/html; charset=UTF-8');

        // Other customer viewing this shipment -> 403 Forbidden
        $unauthResp = $this->actingAs($otherCustomer)->get(route('shipments.show', $myShipment->id));
        $unauthResp->assertStatus(403);
    }

    public function test_api_shipments_endpoint_returns_json_for_api_clients(): void
    {
        // 1. Unauthenticated API returns 401 JSON
        $unauthResp = $this->getJson('/api/shipments');
        $unauthResp->assertStatus(401);

        // 2. Authenticated API returns 200 JSON with structure
        $loginResp = $this->postJson('/api/auth/login', [
            'email'    => 'admin@cargotrace.com',
            'password' => 'password123',
        ]);
        $token = $loginResp->json('data.token');

        $apiResp = $this->withHeader('Authorization', 'Bearer ' . $token)->getJson('/api/shipments');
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
