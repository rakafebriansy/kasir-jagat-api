<?php

namespace Tests\Feature\Report;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $user;
    protected $outlet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Dashboard Test Tenant', 'is_active' => true]);
        $this->user = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Report User',
            'email' => 'dash@example.com',
            'password' => bcrypt('password'),
            'role' => 'tenant'
        ]);

        $this->outlet = Outlet::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Dash Outlet'
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_dashboard_summary_returns_correct_omzet()
    {
        // 1. Create 2 orders totaling 300,000
        SalesOrder::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->user->id,
            'order_number' => 'DASH-01',
            'date' => now()->toDateString(),
            'subtotal' => 100000,
            'total_amount' => 100000,
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'source' => 'pos'
        ]);

        SalesOrder::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->user->id,
            'order_number' => 'DASH-02',
            'date' => now()->toDateString(),
            'subtotal' => 200000,
            'total_amount' => 200000,
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'source' => 'pos'
        ]);

        $response = $this->getJson('/api/report/dashboard/summary');

        $response->assertStatus(200)
            ->assertJsonPath('data.omzet', 300000);
    }
}
