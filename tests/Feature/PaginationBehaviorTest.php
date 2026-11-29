<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class PaginationBehaviorTest extends TestCase
{
    public function test_custom_pagination_view_hides_previous_on_first_page_and_shows_next(): void
    {
        // 30 items, 10 per page => 3 pages total
        $items = collect(range(1, 30));
        
        // Page 1
        $paginatorPage1 = new LengthAwarePaginator($items->slice(0, 10), 30, 10, 1, [
            'path' => 'http://localhost/admin/audit-logs',
            'pageName' => 'page',
        ]);

        $renderedPage1 = $paginatorPage1->links()->render();

        // On page 1: Previous MUST NOT be present
        $this->assertStringNotContainsString('Previous', $renderedPage1);
        $this->assertStringNotContainsString('rel="prev"', $renderedPage1);
        
        // On page 1: Next MUST be present
        $this->assertStringContainsString('Next', $renderedPage1);
        $this->assertStringContainsString('rel="next"', $renderedPage1);
    }

    public function test_custom_pagination_view_shows_previous_and_next_on_middle_page(): void
    {
        $items = collect(range(1, 30));
        
        // Page 2
        $paginatorPage2 = new LengthAwarePaginator($items->slice(10, 10), 30, 10, 2, [
            'path' => 'http://localhost/admin/audit-logs',
            'pageName' => 'page',
        ]);

        $renderedPage2 = $paginatorPage2->links()->render();

        // On page 2: Both Previous and Next MUST be present
        $this->assertStringContainsString('Previous', $renderedPage2);
        $this->assertStringContainsString('rel="prev"', $renderedPage2);
        $this->assertStringContainsString('Next', $renderedPage2);
        $this->assertStringContainsString('rel="next"', $renderedPage2);
    }

    public function test_custom_pagination_view_shows_previous_and_hides_next_on_last_page(): void
    {
        $items = collect(range(1, 30));
        
        // Page 3 (Last page)
        $paginatorPage3 = new LengthAwarePaginator($items->slice(20, 10), 30, 10, 3, [
            'path' => 'http://localhost/admin/audit-logs',
            'pageName' => 'page',
        ]);

        $renderedPage3 = $paginatorPage3->links()->render();

        // On page 3: Previous MUST be present
        $this->assertStringContainsString('Previous', $renderedPage3);
        $this->assertStringContainsString('rel="prev"', $renderedPage3);

        // On page 3 (last page): Next MUST NOT be present
        $this->assertStringNotContainsString('Next', $renderedPage3);
        $this->assertStringNotContainsString('rel="next"', $renderedPage3);
    }

    public function test_audit_logs_and_shipments_pages_render_with_pagination(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();
        
        $response = $this->actingAs($admin)->get('/admin/audit-logs');
        $response->assertStatus(200);

        $responseShipments = $this->actingAs($admin)->withSession(['locale' => 'en'])->get('/shipments');
        $responseShipments->assertStatus(200);
        $responseShipments->assertSee('Cargo Shipments Manifest');

        $responseShipmentsId = $this->actingAs($admin)->withSession(['locale' => 'id'])->get('/shipments');
        $responseShipmentsId->assertStatus(200);
        $responseShipmentsId->assertSee('Manifest Pengiriman Kargo');
    }
}
