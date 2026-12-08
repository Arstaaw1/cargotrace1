<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Tests\TestCase;

class AuditLogSecurityAndFilterTest extends TestCase
{
    protected User $admin;
    protected User $operator;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin@cargotrace.com'],
            ['name' => 'Serena', 'password' => bcrypt('password123'), 'role' => User::ROLE_ADMIN, 'is_active' => true]
        );

        $this->operator = User::firstOrCreate(
            ['email' => 'operator@cargotrace.com'],
            ['name' => 'Abian', 'password' => bcrypt('password123'), 'role' => User::ROLE_OPERATOR, 'is_active' => true]
        );

        $this->customer = User::firstOrCreate(
            ['email' => 'customer@cargotrace.com'],
            ['name' => 'Karina', 'password' => bcrypt('password123'), 'role' => User::ROLE_CUSTOMER, 'is_active' => true]
        );

        // Seed representative audit logs for testing filters in cargotrace_test_db
        AuditLog::create([
            'user_id'     => $this->operator->id,
            'action'      => 'tracking_event_added',
            'module'      => 'tracking',
            'description' => "Tracking event 'Customs Cleared' added to shipment CT-SUB-2002.",
            'ip_address'  => '127.0.0.1',
        ]);

        AuditLog::create([
            'user_id'     => $this->operator->id,
            'action'      => 'shipment_created',
            'module'      => 'shipment',
            'description' => "Shipment CT-TEST-9999 created.",
            'ip_address'  => '127.0.0.1',
        ]);

        AuditLog::create([
            'user_id'     => $this->admin->id,
            'action'      => 'login',
            'module'      => 'auth',
            'description' => "User Serena authenticated.",
            'ip_address'  => '127.0.0.1',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.audit.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_operator_and_customer_are_forbidden_from_audit_logs(): void
    {
        $responseOperator = $this->actingAs($this->operator)->get(route('admin.audit.index'));
        $responseOperator->assertStatus(403);

        $responseCustomer = $this->actingAs($this->customer)->get(route('admin.audit.index'));
        $responseCustomer->assertStatus(403);
    }

    public function test_admin_can_view_audit_logs_with_stats_and_pagination(): void
    {
        $response = $this->actingAs($this->admin)
            ->withSession(['locale' => 'id'])
            ->get(route('admin.audit.index'));
        $response->assertStatus(200);
        $response->assertSee('Log Keamanan &amp; Operasional', false);
        $response->assertSee(__('Immutable Read-Only Trail'));
        $response->assertSee(__('Total Audit Logs'));
        $response->assertSee(__('Operational Activities'));
        $response->assertSee(__('Test Suite Artifacts'));
        $response->assertSee('PELACAKAN');
        $response->assertSee('Event Pelacakan Ditambahkan');
        $response->assertSee('Pengiriman CT-TEST-9999 dibuat.');

        $englishResponse = $this->actingAs($this->admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.audit.index'));
        $englishResponse->assertStatus(200);
        $englishResponse->assertSee('Security &amp; Operational Audit Logs', false);
        $englishResponse->assertSee('Immutable Read-Only Trail');
        $englishResponse->assertSee('Total Audit Logs');
        $englishResponse->assertSee('Operational Activities');
        $englishResponse->assertSee('Test Suite Artifacts');
        $englishResponse->assertSee('TRACKING');
        $englishResponse->assertSee('Tracking Event Added');
        $englishResponse->assertSee('Shipment CT-TEST-9999 created.');
    }

    public function test_audit_logs_can_be_filtered_by_search_keyword(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.audit.index', [
            'search' => 'CT-SUB-2002'
        ]));

        $response->assertStatus(200);
        $response->assertSee('CT-SUB-2002');
    }

    public function test_audit_logs_can_be_filtered_by_module(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.audit.index', [
            'module' => 'tracking'
        ]));

        $response->assertStatus(200);
        $response->assertSee('tracking');
    }

    public function test_audit_logs_can_be_filtered_by_category(): void
    {
        // Filter testing category
        $responseTest = $this->actingAs($this->admin)->get(route('admin.audit.index', [
            'category' => 'testing'
        ]));
        $responseTest->assertStatus(200);
        $responseTest->assertSee(__('Test Artifact'));

        // Filter operational category
        $responseOp = $this->actingAs($this->admin)->get(route('admin.audit.index', [
            'category' => 'operational'
        ]));
        $responseOp->assertStatus(200);
        $responseOp->assertSee('CT-SUB-2002');

        // Filter administrative category
        $responseAdmin = $this->actingAs($this->admin)->get(route('admin.audit.index', [
            'category' => 'administrative'
        ]));
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('auth');
    }

    public function test_audit_logs_can_be_filtered_by_date_range(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.audit.index', [
            'date_from' => '2026-01-01',
            'date_to'   => '2026-12-31',
        ]));

        $response->assertStatus(200);
    }
}
