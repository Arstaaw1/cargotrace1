<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\ShipmentService;
use Tests\TestCase;

class ShipmentStatusManagementTest extends TestCase
{
    protected User $operator;
    protected User $customer;
    protected Location $origin;
    protected Location $dest;
    protected Carrier $carrier;

    protected function setUp(): void
    {
        parent::setUp();
        session()->flush();

        $this->operator = User::where('role', User::ROLE_OPERATOR)->first()
            ?? User::factory()->create(['role' => User::ROLE_OPERATOR]);

        $this->customer = User::factory()->create([
            'name'  => 'Status Test Customer',
            'email' => 'statustest_' . uniqid() . '@example.com',
            'role'  => User::ROLE_CUSTOMER,
        ]);

        $this->origin  = Location::first() ?? Location::factory()->create();
        $this->dest    = Location::where('id', '!=', $this->origin->id)->first() ?? Location::factory()->create();
        $this->carrier = Carrier::first() ?? Carrier::factory()->create();
    }

    protected function tearDown(): void
    {
        Shipment::where('user_id', $this->customer->id)->forceDelete();
        $this->customer->delete();
        parent::tearDown();
    }

    public function test_valid_main_status_lifecycle_transitions_create_tracking_events_and_preserve_history(): void
    {
        /** @var ShipmentService $shipmentService */
        $shipmentService = app(ShipmentService::class);

        $shipment = $shipmentService->createShipment([
            'tracking_number'    => 'CT-FLOW-' . rand(1000, 9999),
            'user_id'            => $this->customer->id,
            'carrier_id'         => $this->carrier->id,
            'origin_id'          => $this->origin->id,
            'destination_id'     => $this->dest->id,
            'sender_name'        => 'Factory A',
            'receiver_name'      => 'Client B',
            'transport_mode'     => 'sea',
            'cargo_type'         => 'Machinery',
            'weight_kg'          => 1500,
            'quantity'           => 10,
            'status'             => Shipment::STATUS_PENDING,
            'shipping_date'      => now()->subDays(2),
            'estimated_delivery' => now()->addDays(5),
        ], $this->operator->id);

        // Initial creation produces 1 tracking event
        $this->assertEquals(1, $shipment->trackingEvents()->count());
        $this->assertEquals(Shipment::STATUS_PENDING, $shipment->status);

        // Step 1: pending -> confirmed (BOOKED)
        $this->actingAs($this->operator)->post("/shipments/{$shipment->id}/tracking", [
            'status'        => Shipment::STATUS_CONFIRMED,
            'title'         => 'Booking Confirmed',
            'location_name' => 'Jakarta Booking Desk',
            'event_time'    => now()->subHours(20)->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        // Step 2: confirmed -> picked_up (PICKED_UP)
        $this->actingAs($this->operator)->post("/shipments/{$shipment->id}/tracking", [
            'status'        => Shipment::STATUS_PICKED_UP,
            'title'         => 'Cargo Picked Up',
            'location_name' => 'Tanjung Priok Gate 2',
            'event_time'    => now()->subHours(15)->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        // Step 3: picked_up -> in_transit (IN_TRANSIT)
        $this->actingAs($this->operator)->post("/shipments/{$shipment->id}/tracking", [
            'status'        => Shipment::STATUS_IN_TRANSIT,
            'title'         => 'Vessel Departed',
            'location_name' => 'Java Sea Corridor',
            'event_time'    => now()->subHours(10)->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        // Step 4: in_transit -> delivered (DELIVERED)
        $this->actingAs($this->operator)->post("/shipments/{$shipment->id}/tracking", [
            'status'        => Shipment::STATUS_DELIVERED,
            'title'         => 'Cargo Delivered to Consignee',
            'location_name' => 'Singapore PSA Terminal',
            'event_time'    => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $shipment->refresh();

        // All 5 events preserved in chronological history
        $this->assertEquals(5, $shipment->trackingEvents()->count());
        $this->assertEquals(Shipment::STATUS_DELIVERED, $shipment->status);
        $this->assertNotNull($shipment->actual_delivery);
    }

    public function test_invalid_status_transitions_are_rejected_for_web_and_api(): void
    {
        $shipment = Shipment::create([
            'tracking_number' => 'CT-INV-' . rand(1000, 9999),
            'user_id'         => $this->customer->id,
            'origin_id'       => $this->origin->id,
            'destination_id'  => $this->dest->id,
            'sender_name'     => 'Sender',
            'receiver_name'   => 'Receiver',
            'transport_mode'  => 'air',
            'cargo_type'      => 'Electronics',
            'weight_kg'       => 100,
            'quantity'        => 2,
            'status'          => Shipment::STATUS_PENDING,
        ]);

        // Web: pending -> delivered directly is invalid
        $webResp = $this->actingAs($this->operator)->post("/shipments/{$shipment->id}/tracking", [
            'status'        => Shipment::STATUS_DELIVERED,
            'title'         => 'Invalid Direct Delivery',
            'location_name' => 'Hub',
            'event_time'    => now()->format('Y-m-d H:i:s'),
        ]);
        $webResp->assertSessionHasErrors('status');
        $this->assertEquals(Shipment::STATUS_PENDING, $shipment->fresh()->status);
        $this->assertEquals(0, $shipment->trackingEvents()->count());

        // API: pending -> delivered directly returns 422
        $token = $this->operator->createToken('test')->plainTextToken;
        $apiResp = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/shipments/{$shipment->id}/tracking-events", [
                'status'        => Shipment::STATUS_DELIVERED,
                'title'         => 'Invalid API Delivery',
                'location_name' => 'Hub',
            ]);
        $apiResp->assertStatus(422)->assertJsonValidationErrors('status');
        $this->assertEquals(Shipment::STATUS_PENDING, $shipment->fresh()->status);
    }

    public function test_delivered_shipment_cannot_revert_to_previous_status(): void
    {
        $shipment = Shipment::create([
            'tracking_number' => 'CT-TERM-' . rand(1000, 9999),
            'user_id'         => $this->customer->id,
            'origin_id'       => $this->origin->id,
            'destination_id'  => $this->dest->id,
            'sender_name'     => 'Sender',
            'receiver_name'   => 'Receiver',
            'transport_mode'  => 'sea',
            'cargo_type'      => 'Goods',
            'weight_kg'       => 500,
            'quantity'        => 5,
            'status'          => Shipment::STATUS_DELIVERED,
            'actual_delivery' => now(),
        ]);

        // Attempt to revert via tracking event
        $trackResp = $this->actingAs($this->operator)->post("/shipments/{$shipment->id}/tracking", [
            'status'        => Shipment::STATUS_IN_TRANSIT,
            'title'         => 'Invalid Revert',
            'location_name' => 'Port',
            'event_time'    => now()->format('Y-m-d H:i:s'),
        ]);
        $trackResp->assertSessionHasErrors('status');
        $this->assertEquals(Shipment::STATUS_DELIVERED, $shipment->fresh()->status);

        // Attempt to revert via shipment update form
        $updateResp = $this->actingAs($this->operator)->put("/shipments/{$shipment->id}", [
            'user_id'        => $this->customer->id,
            'origin_id'      => $this->origin->id,
            'destination_id' => $this->dest->id,
            'sender_name'    => 'Sender',
            'receiver_name'  => 'Receiver',
            'transport_mode' => 'sea',
            'cargo_type'     => 'Goods',
            'weight_kg'      => 500,
            'quantity'       => 5,
            'status'         => Shipment::STATUS_PENDING,
        ]);
        $updateResp->assertSessionHasErrors('status');
        $this->assertEquals(Shipment::STATUS_DELIVERED, $shipment->fresh()->status);
    }

    public function test_updating_status_via_shipment_edit_creates_tracking_event_and_syncs_views(): void
    {
        $shipment = Shipment::create([
            'tracking_number' => 'CT-SYNC-' . rand(1000, 9999),
            'user_id'         => $this->customer->id,
            'origin_id'       => $this->origin->id,
            'destination_id'  => $this->dest->id,
            'sender_name'     => 'Sender',
            'receiver_name'   => 'Receiver',
            'transport_mode'  => 'sea',
            'cargo_type'      => 'Container',
            'weight_kg'       => 2000,
            'quantity'        => 1,
            'status'          => Shipment::STATUS_CONFIRMED,
        ]);

        // Operator updates status from confirmed -> picked_up via edit page
        $this->actingAs($this->operator)->put("/shipments/{$shipment->id}", [
            'user_id'        => $this->customer->id,
            'origin_id'      => $this->origin->id,
            'destination_id' => $this->dest->id,
            'sender_name'    => 'Sender',
            'receiver_name'  => 'Receiver',
            'transport_mode' => 'sea',
            'cargo_type'     => 'Container',
            'weight_kg'      => 2000,
            'quantity'       => 1,
            'status'         => Shipment::STATUS_PICKED_UP,
        ])->assertRedirect();

        $shipment->refresh();
        $this->assertEquals(Shipment::STATUS_PICKED_UP, $shipment->status);
        $this->assertEquals(1, $shipment->trackingEvents()->count());
        $this->assertEquals(Shipment::STATUS_PICKED_UP, $shipment->trackingEvents()->latest('id')->first()->status);

        // Verify consistency across Dashboard, Show, Tracking, and API (in English locale for clear label check)
        $dashResp = $this->actingAs($this->customer)->withSession(['locale' => 'en'])->get('/dashboard');
        $dashResp->assertStatus(200)->assertSee('Picked Up');

        $showResp = $this->actingAs($this->customer)->withSession(['locale' => 'en'])->get("/shipments/{$shipment->id}");
        $showResp->assertStatus(200)->assertSee('Picked Up');

        $trackResp = $this->actingAs($this->customer)->withSession(['locale' => 'en'])->get('/track?q=' . $shipment->tracking_number);
        $trackResp->assertStatus(200)->assertSee('Picked Up');

        $token = $this->customer->createToken('sync_test')->plainTextToken;
        $apiResp = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson("/api/shipments/{$shipment->id}");
        $apiResp->assertStatus(200)->assertJsonPath('data.status', Shipment::STATUS_PICKED_UP);
    }

    public function test_shipment_status_matches_chronologically_latest_valid_tracking_event(): void
    {
        $shipment = Shipment::create([
            'tracking_number' => 'CT-CHRON-' . rand(1000, 9999),
            'user_id'         => $this->customer->id,
            'origin_id'       => $this->origin->id,
            'destination_id'  => $this->dest->id,
            'sender_name'     => 'Sender',
            'receiver_name'   => 'Receiver',
            'transport_mode'  => 'sea',
            'cargo_type'      => 'Container',
            'weight_kg'       => 2000,
            'quantity'        => 1,
            'status'          => Shipment::STATUS_IN_TRANSIT,
        ]);

        // Add current in_transit event at T = now()
        $this->actingAs($this->operator)->post("/shipments/{$shipment->id}/tracking", [
            'status'        => Shipment::STATUS_IN_TRANSIT,
            'title'         => 'Arrived Midway Waypoint',
            'location_name' => 'Malacca Strait',
            'event_time'    => now()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        // Add a backdated historical event (T = 5 hours ago) with status picked_up (valid? wait: in_transit -> picked_up is invalid transition on current state; use at_port or delayed -> wait: if backdated event is same status in_transit at earlier location)
        // Add a valid transition to at_port at T = +1 hour (future/latest)
        $this->actingAs($this->operator)->post("/shipments/{$shipment->id}/tracking", [
            'status'        => Shipment::STATUS_AT_PORT,
            'title'         => 'Docked at Destination Port',
            'location_name' => 'Rotterdam Port',
            'event_time'    => now()->addHour()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        // Now add a delayed-entry in_transit checkpoint that happened 2 hours BEFORE docking
        $this->actingAs($this->operator)->post("/shipments/{$shipment->id}/tracking", [
            'status'        => Shipment::STATUS_IN_TRANSIT,
            'title'         => 'Late Telemetry Sync: Approaching Port',
            'location_name' => 'English Channel',
            'event_time'    => now()->subHours(2)->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        // Even though the last inserted row had status in_transit, the chronologically latest event is AT_PORT!
        $shipment->refresh();
        $this->assertEquals(3, $shipment->trackingEvents()->count());
        $this->assertEquals(Shipment::STATUS_AT_PORT, $shipment->status);
        $this->assertEquals('Rotterdam Port', $shipment->current_location_name);
    }
}
