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
        $this->variant = ItemVariant::create([
            'item_id' => $item->id, 
            'uom_id' => $uom->id, 
            'sku' => 'X-001', 
            'cost_price' => 8000,
            'selling_price' => 10000
        ]);

        $this->stock = Stock::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'item_id' => $item->id,
            'item_variant_id' => $this->variant->id,
            'quantity' => 100
        ]);
    }

    public function test_employee_cancellation_requires_otp()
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

        // 2. Employee tries to cancel without OTP
        Sanctum::actingAs($this->employee);
        $response = $this->postJson("/api/sales/orders/{$order->id}/cancel", ['reason' => 'Salah harga']);

        $response->assertStatus(400)
            ->assertJsonPath('message', 'Kode OTP wajib diisi untuk melakukan pembatalan.');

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

        // 5. Employee submits with CORRECT OTP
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
}
