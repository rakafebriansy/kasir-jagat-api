<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use App\Modules\MasterData\Models\Uom;
use App\Modules\Partner\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class StockInboundTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $user;
    protected $outlet;
    protected $item;
    protected $variant;
    protected $supplier;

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

        $this->supplier = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Supplier'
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
            'name' => 'Standard',
            'cost_price' => 8000,
            'selling_price' => 10000
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_can_process_inbound_and_update_stock()
    {
        $data = [
            'outlet_id' => $this->outlet->id,
            'supplier_id' => $this->supplier->id,
            'reference_number' => 'INB-001',
            'inbound_date' => now()->toDateString(),
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'item_variant_id' => $this->variant->id,
                    'quantity' => 50,
                    'cost_price' => 8000
                ]
            ]
        ];

        $response = $this->postJson('/api/inventory/inbounds', $data);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Penerimaan barang berhasil diproses.');

        // Verify Stock
        $this->assertDatabaseHas('stocks', [
            'outlet_id' => $this->outlet->id,
            'item_id' => $this->item->id,
            'quantity' => 50
        ]);

        // Verify History
        $this->assertDatabaseHas('stock_histories', [
            'item_id' => $this->item->id,
            'quantity_change' => 50,
            'reference_type' => 'inbound'
        ]);
    }

    public function test_can_list_stocks()
    {
        // Setup initial stock via direct DB
        \Illuminate\Support\Facades\DB::table('stocks')->insert([
            'id' => \Illuminate\Support\Str::uuid(),
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'item_id' => $this->item->id,
            'item_variant_id' => $this->variant->id,
            'quantity' => 100,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $response = $this->getJson('/api/inventory/stocks');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.quantity', 100);
    }
}
