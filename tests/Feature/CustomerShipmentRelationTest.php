<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Tests\TestCase;

class CustomerShipmentRelationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        session()->flush();
    }

    /**
     * 1. Test Eloquent relations on User and Shipment models
     */
    public function test_eloquent_relations_between_user_and_shipment(): void
    {
        $customer = User::factory()->create([
            'name' => 'Eloquent Customer',
            'email' => 'eloquent_' . uniqid() . '@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $origin = Location::first() ?? Location::factory()->create();
        $dest = Location::where('id', '!=', $origin->id)->first() ?? Location::factory()->create();
        $carrier = Carrier::first() ?? Carrier::factory()->create();

        $shipment = Shipment::create([
            'tracking_number' => 'CT-REL-' . rand(1000, 9999),
            'user_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'sender_name' => 'Sender Co',
            'receiver_name' => 'Receiver Co',
            'transport_mode' => 'air',
            'cargo_type' => 'Precision Instruments',
            'weight_kg' => 150,
            'quantity' => 2,
            'status' => 'confirmed',
        ]);

        // Customer -> shipments (HasMany)
        $this->assertTrue($customer->shipments->contains($shipment));
        $this->assertInstanceOf(Shipment::class, $customer->shipments->first());

        // Shipment -> customer & user (BelongsTo)
        $this->assertEquals($customer->id, $shipment->customer->id);
        $this->assertEquals($customer->id, $shipment->user->id);
        $this->assertInstanceOf(User::class, $shipment->customer);
        $this->assertInstanceOf(User::class, $shipment->user);

        // Cleanup
        $shipment->delete();
        $customer->delete();
    }

    /**
     * 2. Operator creates shipment selecting a Customer, verified in DB and customer's dashboard
     */
    public function test_operator_creates_shipment_with_customer_and_appears_on_customer_dashboard(): void
    {
        $operator = User::where('role', User::ROLE_OPERATOR)->first() ?? User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $targetCustomer = User::factory()->create([
            'name' => 'Budi Client',
            'email' => 'budi_' . uniqid() . '@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $origin = Location::first() ?? Location::factory()->create();
        $dest = Location::where('id', '!=', $origin->id)->first() ?? Location::factory()->create();
        $carrier = Carrier::first() ?? Carrier::factory()->create();
        $trackingNumber = 'CT-BUDI-' . rand(1000, 9999);

        // Operator creates shipment specifying targetCustomer id
        $response = $this->actingAs($operator)->post('/shipments', [
            'tracking_number'    => $trackingNumber,
            'reference_number'   => 'PO-BUDI-2026',
            'user_id'            => $targetCustomer->id,
            'carrier_id'         => $carrier->id,
            'origin_id'          => $origin->id,
            'destination_id'     => $dest->id,
            'sender_name'        => 'Global Factory',
            'receiver_name'      => $targetCustomer->name,
            'transport_mode'     => 'sea',
            'cargo_type'         => 'Textile Fabrics',
            'weight_kg'          => 4500,
            'quantity'           => 40,
            'status'             => 'in_transit',
            'shipping_date'      => now()->format('Y-m-d H:i:s'),
            'estimated_delivery' => now()->addDays(10)->format('Y-m-d H:i:s'),
        ]);

        $response->assertRedirect();

        // Verify in Database
        $this->assertDatabaseHas('shipments', [
            'tracking_number' => $trackingNumber,
            'user_id'         => $targetCustomer->id,
        ]);

        $shipment = Shipment::where('tracking_number', $trackingNumber)->first();
        $this->assertNotNull($shipment);
        $this->assertEquals($targetCustomer->id, $shipment->user_id);

        // Target Customer logs in -> must see on dashboard and shipments page
        $dashResp = $this->actingAs($targetCustomer)->get('/dashboard');
        $dashResp->assertStatus(200);
        $dashResp->assertSee($trackingNumber);

        $shipmentsResp = $this->actingAs($targetCustomer)->get('/shipments');
        $shipmentsResp->assertStatus(200);
        $shipmentsResp->assertSee($trackingNumber);

        // Target Customer can view shipment detail
        $showResp = $this->actingAs($targetCustomer)->get('/shipments/' . $shipment->id);
        $showResp->assertStatus(200);
        $showResp->assertSee($trackingNumber);

        // Cleanup
        $shipment->delete();
        $targetCustomer->delete();
    }

    /**
     * 3. Isolation & Privacy: Customer CANNOT see or access another Customer's shipment
     */
    public function test_customer_cannot_see_or_access_other_customer_shipment(): void
    {
        $customerA = User::factory()->create([
            'name' => 'Customer A',
            'email' => 'custA_' . uniqid() . '@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $customerB = User::factory()->create([
            'name' => 'Customer B',
            'email' => 'custB_' . uniqid() . '@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $origin = Location::first() ?? Location::factory()->create();
        $dest = Location::where('id', '!=', $origin->id)->first() ?? Location::factory()->create();

        $shipmentA = Shipment::create([
            'tracking_number' => 'CT-PRV-A-' . rand(1000, 9999),
            'user_id' => $customerA->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'sender_name' => 'Sender A',
            'receiver_name' => 'Receiver A',
            'transport_mode' => 'air',
            'cargo_type' => 'Private Pharma A',
            'weight_kg' => 200,
            'quantity' => 5,
            'status' => 'in_transit',
        ]);

        // Customer B logs into Web
        $dashB = $this->actingAs($customerB)->get('/dashboard');
        $dashB->assertStatus(200);
        $dashB->assertDontSee($shipmentA->tracking_number);

        $listB = $this->actingAs($customerB)->get('/shipments');
        $listB->assertStatus(200);
        $listB->assertDontSee($shipmentA->tracking_number);

        // Web detail access by unauthorized Customer B -> 403 Forbidden
        $showB = $this->actingAs($customerB)->get('/shipments/' . $shipmentA->id);
        $showB->assertStatus(403);

        // API detail access by unauthorized Customer B -> 403 Forbidden
        $tokenB = $customerB->createToken('api_test')->plainTextToken;
        $apiShowB = $this->withHeader('Authorization', 'Bearer ' . $tokenB)
            ->getJson('/api/shipments/' . $shipmentA->id);
        $apiShowB->assertStatus(403);

        // API list access by Customer B -> does not include shipmentA
        $apiListB = $this->withHeader('Authorization', 'Bearer ' . $tokenB)
            ->getJson('/api/shipments');
        $apiListB->assertStatus(200);
        $this->assertStringNotContainsString($shipmentA->tracking_number, $apiListB->getContent());

        // Cleanup
        $shipmentA->delete();
        $customerA->delete();
        $customerB->delete();
    }

    /**
     * 4. Operator updates shipment to reassign to a different Customer
     */
    public function test_operator_can_reassign_shipment_to_different_customer(): void
    {
        $operator = User::where('role', User::ROLE_OPERATOR)->first() ?? User::factory()->create(['role' => User::ROLE_OPERATOR]);
        $customerOne = User::factory()->create(['name' => 'Customer 1', 'role' => User::ROLE_CUSTOMER]);
        $customerTwo = User::factory()->create(['name' => 'Customer 2', 'role' => User::ROLE_CUSTOMER]);

        $origin = Location::first() ?? Location::factory()->create();
        $dest = Location::where('id', '!=', $origin->id)->first() ?? Location::factory()->create();

        $shipment = Shipment::create([
            'tracking_number' => 'CT-REASSIGN-' . rand(1000, 9999),
            'user_id' => $customerOne->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'sender_name' => 'Sender Initial',
            'receiver_name' => 'Receiver Initial',
            'transport_mode' => 'sea',
            'cargo_type' => 'Raw Commodities',
            'weight_kg' => 10000,
            'quantity' => 100,
            'status' => 'confirmed',
        ]);

        $this->assertEquals($customerOne->id, $shipment->user_id);

        // Operator updates user_id to customerTwo
        $updateResp = $this->actingAs($operator)->put('/shipments/' . $shipment->id, [
            'user_id'            => $customerTwo->id,
            'origin_id'          => $origin->id,
            'destination_id'     => $dest->id,
            'sender_name'        => 'Sender Initial',
            'receiver_name'      => 'Receiver Reassigned',
            'transport_mode'     => 'sea',
            'cargo_type'         => 'Raw Commodities',
            'weight_kg'          => 10000,
            'quantity'           => 100,
            'status'             => 'confirmed',
        ]);

        $updateResp->assertRedirect();

        $shipment->refresh();
        $this->assertEquals($customerTwo->id, $shipment->user_id);

        // Customer 2 now sees it
        $dash2 = $this->actingAs($customerTwo)->get('/dashboard');
        $dash2->assertSee($shipment->tracking_number);

        // Customer 1 no longer sees it
        $dash1 = $this->actingAs($customerOne)->get('/dashboard');
        $dash1->assertDontSee($shipment->tracking_number);

        // Cleanup
        $shipment->delete();
        $customerOne->delete();
        $customerTwo->delete();
    }
}
