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

        $this->outlet = Outlet::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Cancel Outlet'
        ]);

        $uom = Uom::create(['name' => 'Pcs', 'tenant_id' => null]);
        $item = Item::create(['tenant_id' => $this->tenant->id, 'name' => 'Item X']);
        $this->variant = ItemVariant::create([
            'item_id' => $item->id, 
            'uom_id' => $uom->id, 
            'sku' => 'X-001', 
            'cost_price' => 8000,
            'price_tiers' => [
                ['tier_qty' => 1, 'tier_price' => 10000]
            ]
        ]);

        $this->stock = Stock::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'item_id' => $item->id,
            'quantity' => 100
        ]);
    }

    public function test_employee_cancellation_flow()
    {
        // 1. Create a paid order
        $order = SalesOrder::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->employee->id,
            'order_number' => 'TEST-001',
            'created_at' => now(),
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

        // 2. Employee tries to cancel without OTP (Should now be ASYNCHRONOUS PENDING)
        Sanctum::actingAs($this->employee);
        $response = $this->postJson("/api/sales/orders/{$order->id}/cancel", ['reason' => 'Salah harga']);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Permohonan pembatalan berhasil dikirim. Menunggu persetujuan pemilik.');

        $this->assertDatabaseHas('sales_orders', [
            'id' => $order->id,
            'order_status' => 'cancellation_requested'
        ]);

        $this->assertDatabaseHas('sale_cancellations', [
            'sales_order_id' => $order->id,
            'status' => 'pending',
            'requested_by' => $this->employee->id
        ]);

        // 3. Employee requests OTP
        $response = $this->postJson("/api/sales/orders/{$order->id}/request-cancel-otp");
        $response->assertStatus(200)
            ->assertJsonPath('message', 'Kode OTP telah dikirim ke email pemilik. Silakan minta kode tersebut untuk melanjutkan pembatalan.');

        // Extract OTP from Cache
        $cacheKey = 'cancel_otp_' . $order->id;
        $otp = \Illuminate\Support\Facades\Cache::get($cacheKey);
        $this->assertNotNull($otp);

        // 4. Employee submits with WRONG OTP
        $response = $this->postJson("/api/sales/orders/{$order->id}/cancel", [
            'reason' => 'Salah harga',
            'otp' => '000000'
        ]);
        $response->assertStatus(400)
            ->assertJsonPath('message', 'Kode OTP tidak valid atau sudah kedaluwarsa.');

        // 5. Employee submits with CORRECT OTP (Should be SYNCHRONOUS APPROVED)
        $response = $this->postJson("/api/sales/orders/{$order->id}/cancel", [
            'reason' => 'Salah harga',
            'otp' => $otp
        ]);
        $response->assertStatus(200)
            ->assertJsonPath('message', 'Pesanan berhasil dibatalkan menggunakan OTP dan stok dikembalikan.');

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

    public function test_owner_can_approve_cancellation_request()
    {
        // 1. Create a paid order
        $order = SalesOrder::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'user_id' => $this->employee->id,
            'order_number' => 'TEST-002',
            'created_at' => now(),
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
            'quantity' => 2,
            'price_unit' => 5000,
            'total_price' => 10000
        ]);

        $this->stock->decrement('quantity', 2); // Initial stock 100 -> 98

        // 2. Employee requests cancellation (Pending)
        Sanctum::actingAs($this->employee);
        $this->postJson("/api/sales/orders/{$order->id}/cancel", ['reason' => 'Batal asinkron']);

        $cancellation = \App\Modules\Sales\Models\SaleCancellation::where('sales_order_id', $order->id)->first();
        $this->assertEquals('pending', $cancellation->status);
        $this->assertEquals(98, $this->stock->fresh()->quantity);

        // 3. Owner approves the cancellation
        Sanctum::actingAs($this->owner);
        $response = $this->postJson("/api/sales/cancellations/{$order->id}/approve");

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Pembatalan disetujui. Stok telah dikembalikan.');

        // 4. Verify Final State
        $this->assertDatabaseHas('sales_orders', [
            'id' => $order->id,
            'order_status' => 'cancelled'
        ]);

        $this->assertDatabaseHas('sale_cancellations', [
            'id' => $cancellation->id,
            'status' => 'approved',
            'approved_by' => $this->owner->id
        ]);

        $this->assertEquals(100, $this->stock->fresh()->quantity);
    }
}
