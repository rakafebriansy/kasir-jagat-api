<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $owner;
    protected $employee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Auth Test Tenant', 'is_active' => true]);
        
        $this->owner = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Owner',
            'email' => 'kerenr445@gmail.com',
            'password' => bcrypt('password'),
            'role' => 'tenant'
        ]);

        $this->employee = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Employee',
            'email' => 'employee@example.com',
            'password' => bcrypt('password'),
            'role' => 'employee'
        ]);
    }

    /** @test */
    public function employee_cannot_access_owner_only_routes()
    {
        Sanctum::actingAs($this->employee);

        // Test Core routes (Managerial)
        $response = $this->getJson('/api/core/employees');
        $response->assertStatus(403);

        // Test Master Data mutations
        $response = $this->postJson('/api/master-data/items', []);
        $response->assertStatus(403);

        // Test Report/Dashboard
        $response = $this->getJson('/api/report/dashboard/summary');
        $response->assertStatus(403);
    }

    /** @test */
    public function owner_can_access_owner_only_routes()
    {
        Sanctum::actingAs($this->owner);

        $response = $this->getJson('/api/core/employees');
        $response->assertStatus(200);

        // Should not return 403, might return 422 if body empty but that means middleware passed
        $response = $this->postJson('/api/inventory/inbounds', []);
        $this->assertNotEquals(403, $response->status());
    }

    /** @test */
    public function both_can_access_operational_routes()
    {
        // 1. Employee
        Sanctum::actingAs($this->employee);
        $response = $this->getJson('/api/master-data/items');
        $response->assertStatus(200);
        
        // Inventory mutations (should pass middleware, so not 403)
        $response = $this->postJson('/api/inventory/inbounds', []);
        $this->assertNotEquals(403, $response->status());

        // 2. Owner
        Sanctum::actingAs($this->owner);
        $response = $this->getJson('/api/master-data/items');
        $response->assertStatus(200);

        $response = $this->postJson('/api/inventory/inbounds', []);
        $this->assertNotEquals(403, $response->status());
    }
}
