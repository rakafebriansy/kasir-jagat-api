<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use App\Modules\MasterData\Models\Uom;
use App\Modules\Inventory\Models\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $user;
    protected $outlet;
    protected $item;
    protected $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Test Tenant', 'is_active' => true]);
        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'role' => 'tenant'
        ]);

        $this->outlet = Outlet::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Outlet'
        ]);

        $uom = Uom::create(['name' => 'Pcs', 'tenant_id' => null]);
        
        $this->item = Item::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Product'
        ]);

        $this->variant = ItemVariant::create([
            'item_id' => $this->item->id,
            'uom_id' => $uom->id,
            'sku' => 'TS-001',
            'cost_price' => 8000,
            'selling_price' => 10000
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_can_process_adjustment_and_correct_stock()
    {
        // Setup initial stock = 100
        Stock::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'item_id' => $this->item->id,
            'item_variant_id' => $this->variant->id,
            'quantity' => 100
        ]);

        $data = [
            'outlet_id' => $this->outlet->id,
            'adjustment_date' => now()->toDateString(),
            'reason' => 'Stock Correction',
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'item_variant_id' => $this->variant->id,
                    'checked_quantity' => 95 // Loss of 5
                ]
            ]
        ];

        $response = $this->postJson('/api/inventory/adjustments', $data);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Penyesuaian stok berhasil disimpan.');

        // Verify Stock is now 95
        $this->assertDatabaseHas('stocks', [
            'item_id' => $this->item->id,
            'quantity' => 95
        ]);

        // Verify History is -5
        $this->assertDatabaseHas('stock_histories', [
            'item_id' => $this->item->id,
            'quantity_change' => -5,
            'reference_type' => 'adjustment'
        ]);
    }
}
