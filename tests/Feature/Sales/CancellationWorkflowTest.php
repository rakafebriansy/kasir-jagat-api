<?php

namespace Tests\Feature\Sales;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\Inventory\Models\Stock;
use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use App\Modules\MasterData\Models\Uom;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderLine;
use App\Modules\Sales\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class CancellationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $owner;
    protected $employee;
    protected $outlet;
    protected $variant;
    protected $stock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Cancel Test Tenant', 'is_active' => true]);
        $this->owner = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => bcrypt('password'),
            'role' => 'tenant'
        ]);

        $this->employee = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Employee',
            'email' => 'employee@example.com',
            'password' => bcrypt('password'),
            'role' => 'employee'
        ]);

        $this->outlet = Outlet::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Cancel Outlet'
        ]);

        $uom = Uom::create(['name' => 'Pcs', 'tenant_id' => null]);
        $item = Item::create(['tenant_id' => $this->tenant->id, 'name' => 'Item X']);
        $this->variant = ItemVariant::create(['item_id' => $item->id, 'uom_id' => $uom->id, 'sku' => 'X-001', 'base_price' => 10000]);

        $this->stock = Stock::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'item_id' => $item->id,
            'item_variant_id' => $this->variant->id,
            'quantity' => 100
        ]);
    }

    public function test_employee_request_requires_owner_approval_to_revert_stock()
    {
        // 1. Create a paid order
        $order = SalesOrder::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->employee->id,
            'order_number' => 'TEST-001',
            'date' => now()->toDateString(),
            'subtotal' => 10000,
            'total_amount' => 10000,
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'source' => 'pos'
        ]);

        SalesOrderLine::create([
            'sales_order_id' => $order->id,
            'item_id' => $this->variant->item_id,
            'item_variant_id' => $this->variant->id,
            'quantity' => 5,
            'price_unit' => 2000,
            'total_price' => 10000
        ]);

        // Reduce stock manually to simulate initial sale
        $this->stock->decrement('quantity', 5);

        // 2. Employee requests cancellation
        Sanctum::actingAs($this->employee);
        $response = $this->postJson("/api/sales/orders/{$order->id}/cancel", ['reason' => 'Salah harga']);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Permintaan pembatalan telah diajukan ke pemilik.');

        // Verify order status is requested, NOT cancelled yet
        $this->assertDatabaseHas('sales_orders', [
            'id' => $order->id,
            'order_status' => 'cancellation_requested'
        ]);

        // Verify stock is STILL 95
        $this->assertDatabaseHas('stocks', [
            'id' => $this->stock->id,
            'quantity' => 95
        ]);

        // 3. Owner approves cancellation
        Sanctum::actingAs($this->owner);
        $cancellation = \App\Modules\Sales\Models\SaleCancellation::where('sales_order_id', $order->id)->first();
        $response = $this->postJson("/api/sales/cancellations/{$cancellation->id}/approve");

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Pembatalan disetujui. Stok telah dikembalikan.');

        // Verify order status is cancelled and stock is 100
        $this->assertDatabaseHas('sales_orders', [
            'id' => $order->id,
            'order_status' => 'cancelled'
        ]);

        $this->assertDatabaseHas('stocks', [
            'id' => $this->stock->id,
            'quantity' => 100
        ]);
    }
}
