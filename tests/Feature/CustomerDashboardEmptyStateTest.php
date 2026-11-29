<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Tests\TestCase;

class CustomerDashboardEmptyStateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        session()->flush();
    }

    public function test_new_customer_without_shipments_sees_indonesian_empty_state_by_default(): void
    {
        $newCustomer = User::factory()->create([
            'name' => 'Customer Baru',
            'email' => 'newcustomer_' . uniqid() . '@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $response = $this->actingAs($newCustomer)->withSession(['locale' => 'id'])->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Kamu belum memiliki pengiriman. Informasi pengirimanmu akan muncul di sini setelah didaftarkan.');
        $response->assertSee('Belum Ada Pengiriman');

        // Cleanup
        $newCustomer->delete();
    }

    public function test_new_customer_without_shipments_sees_english_empty_state_when_locale_is_en(): void
    {
        $newCustomer = User::factory()->create([
            'name' => 'New Customer',
            'email' => 'newcustomer_en_' . uniqid() . '@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $response = $this->actingAs($newCustomer)->withSession(['locale' => 'en'])->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee("You don't have any shipments yet. Your shipment information will appear here once it has been registered.");
        $response->assertSee('No Shipments Yet');

        // Cleanup
        $newCustomer->delete();
    }

    public function test_customer_with_shipment_sees_shipments_list_not_empty_state(): void
    {
        $customer = User::factory()->create([
            'name' => 'Customer Ada Shipment',
            'email' => 'customer_with_shipment_' . uniqid() . '@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $origin = Location::first() ?? Location::factory()->create();
        $dest = Location::where('id', '!=', $origin->id)->first() ?? Location::factory()->create();
        $carrier = Carrier::first() ?? Carrier::factory()->create();

        $shipment = Shipment::create([
            'tracking_number' => 'CT-CUST-' . rand(1000, 9999),
            'reference_number' => 'REF-CUST-1',
            'user_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'sender_name' => 'Supplier Inc',
            'receiver_name' => $customer->name,
            'cargo_type' => 'Electronic Parts',
            'transport_mode' => 'air',
            'status' => 'in_transit',
            'current_location_name' => 'In Flight',
            'current_lat' => 1.3521,
            'current_lng' => 103.8198,
            'shipping_date' => now()->subDay(),
            'estimated_delivery' => now()->addDays(2),
        ]);

        $response = $this->actingAs($customer)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee($shipment->tracking_number);
        $response->assertDontSee("You don't have any shipments yet. Your shipment information will appear here once it has been registered.");
        $response->assertDontSee('Kamu belum memiliki pengiriman. Informasi pengirimanmu akan muncul di sini setelah didaftarkan.');

        // Cleanup
        $shipment->delete();
        $customer->delete();
    }

    public function test_customer_only_sees_own_shipment_on_dashboard(): void
    {
        $customer1 = User::factory()->create([
            'name' => 'Customer Satu',
            'email' => 'cust1_' . uniqid() . '@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $customer2 = User::factory()->create([
            'name' => 'Customer Dua',
            'email' => 'cust2_' . uniqid() . '@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $origin = Location::first() ?? Location::factory()->create();
        $dest = Location::where('id', '!=', $origin->id)->first() ?? Location::factory()->create();
        $carrier = Carrier::first() ?? Carrier::factory()->create();

        $shipmentCustomer2 = Shipment::create([
            'tracking_number' => 'CT-SECRET-' . rand(1000, 9999),
            'reference_number' => 'REF-SECRET-9',
            'user_id' => $customer2->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'sender_name' => 'Supplier Two',
            'receiver_name' => $customer2->name,
            'cargo_type' => 'Medical Supplies',
            'transport_mode' => 'sea',
            'status' => 'pending',
            'shipping_date' => now(),
            'estimated_delivery' => now()->addDays(5),
        ]);

        // Customer 1 visits dashboard
        $response = $this->actingAs($customer1)->withSession(['locale' => 'id'])->get('/dashboard');

        $response->assertStatus(200);
        // Customer 1 has 0 shipments, so should see empty state
        $response->assertSee('Kamu belum memiliki pengiriman. Informasi pengirimanmu akan muncul di sini setelah didaftarkan.');
        // Customer 1 MUST NOT see Customer 2's tracking number
        $response->assertDontSee($shipmentCustomer2->tracking_number);

        // Cleanup
        $shipmentCustomer2->delete();
        $customer1->delete();
        $customer2->delete();
    }
}
