<?php

namespace Tests\Feature\Sales;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\Inventory\Models\Stock;
use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use App\Modules\MasterData\Models\Uom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class PosCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $user;
    protected $outlet;
    protected $item;
    protected $variant;
    protected $stock;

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
            'name' => 'POS Outlet'
        ]);

        $uom = Uom::create(['name' => 'Pcs', 'tenant_id' => null]);
        
        $this->item = Item::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Product X'
        ]);

        $this->variant = ItemVariant::create([
            'item_id' => $this->item->id,
            'uom_id' => $uom->id,
            'sku' => 'X-001',
            'name' => 'Standard',
            'cost_price' => 15000,
            'price_tiers' => [
                ['tier_qty' => 1, 'tier_price' => 20000]
            ]
        ]);

        // Initial Stock = 100
        $this->stock = Stock::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'item_id' => $this->item->id,
            'quantity' => 100
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_pos_checkout_reduces_stock_and_creates_paid_order()
    {
        $data = [
            'outlet_id' => $this->outlet->id,
            'payment_method' => 'cash',
            'amount_paid' => 40000,
            'items' => [
                [
                    'item_id' => $this->item->id,
                    'item_variant_id' => $this->variant->id,
                    'quantity' => 2,
                    'price_unit' => 20000
                ]
            ]
        ];

        $response = $this->postJson('/api/sales/pos/checkout', $data);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Transaksi POS berhasil diselesaikan.');

        // Verify stock reduced to 98
        $this->assertDatabaseHas('stocks', [
            'id' => $this->stock->id,
            'quantity' => 98
        ]);

        // Verify stock history created
        $this->assertDatabaseHas('stock_histories', [
            'item_id' => $this->item->id,
            'quantity_change' => -2,
            'reference_type' => 'sale'
        ]);

        // Verify paid order and payment
        $this->assertDatabaseHas('sales_orders', [
            'payment_status' => 'paid',
            'total_amount' => 40000
        ]);

        $this->assertDatabaseHas('payments', [
            'amount' => 40000,
            'payment_method' => 'cash'
        ]);
    }
}
