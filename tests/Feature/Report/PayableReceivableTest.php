<?php

namespace Tests\Feature\Report;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\Partner\Models\Customer;
use App\Modules\Partner\Models\Supplier;
use App\Modules\Inventory\Models\StockInbound;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Report\Models\AccountReceivable;
use App\Modules\Report\Models\AccountPayable;
use App\Modules\Report\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class PayableReceivableTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $user;
    protected $customer;
    protected $outlet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Report Test Tenant', 'is_active' => true]);
        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test User',
            'email' => 'report@example.com',
            'password' => bcrypt('password'),
            'role' => 'tenant'
        ]);

        $this->outlet = Outlet::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Report Outlet'
        ]);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Credit Customer'
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_sales_credit_is_automatically_created_for_unpaid_orders()
    {
        $order = SalesOrder::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'TEST-CREDIT-01',
            'created_at' => now(),
            'subtotal' => 200000,
            'total_amount' => 200000,
            'payment_status' => 'unpaid',
            'order_status' => 'confirmed',
            'source' => 'b2b'
        ]);

        // Explicit call to simulate integration logic in controller
        ReportService::recordSalesCredit($order);

        $this->assertDatabaseHas('account_receivables', [
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'customer_id' => $this->customer->id,
            'source_id' => $order->id,
            'amount_due' => 200000,
            'status' => 'unpaid'
        ]);
    }

    public function test_partial_payment_updates_receivable_and_order_status()
    {
        $order = SalesOrder::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'TEST-PAY-01',
            'created_at' => now(),
            'subtotal' => 100000,
            'total_amount' => 100000,
            'payment_status' => 'unpaid',
            'order_status' => 'confirmed',
            'source' => 'b2b'
        ]);

        ReportService::recordSalesCredit($order);
        $receivable = AccountReceivable::where('source_id', $order->id)->first();

        // 1. Pay 40,000 (Partial)
        $response = $this->postJson("/api/report/receivables/{$receivable->id}/pay", [
            'amount' => 40000,
            'payment_method' => 'cash',
            'notes' => 'Cicilan 1'
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('account_receivables', [
            'id' => $receivable->id,
            'amount_due' => 60000,
            'status' => 'partial'
        ]);
        $this->assertEquals('partial', $order->fresh()->payment_status);

        // 2. Pay remaining 60,000 (Full)
        $this->postJson("/api/report/receivables/{$receivable->id}/pay", [
            'amount' => 60000,
            'payment_method' => 'cash'
        ])->assertStatus(200);

        $this->assertDatabaseHas('account_receivables', [
            'id' => $receivable->id,
            'amount_due' => 0,
            'status' => 'paid'
        ]);
        $this->assertEquals('paid', $order->fresh()->payment_status);
    }

    public function test_inbound_debt_is_automatically_created_for_inbounds()
    {
        $supplier = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Supplier A'
        ]);

        $inbound = StockInbound::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'supplier_id' => $supplier->id,
            'reference_number' => 'INB-01',
            'inbound_date' => now()->toDateString()
        ]);

        ReportService::recordInboundDebt($inbound, 500000);

        $this->assertDatabaseHas('account_payables', [
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'supplier_id' => $supplier->id,
            'source_id' => $inbound->id,
            'total_amount' => 500000,
            'amount_due' => 500000,
            'status' => 'unpaid'
        ]);
    }

    public function test_paying_payable_updates_status()
    {
        $supplier = Supplier::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Supplier B'
        ]);

        $payable = AccountPayable::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'supplier_id' => $supplier->id,
            'source_type' => 'inbound',
            'source_id' => \Illuminate\Support\Str::uuid(),
            'total_amount' => 1000000,
            'amount_due' => 1000000,
            'status' => 'unpaid'
        ]);

        // Pay 600,000
        $this->postJson("/api/report/payables/{$payable->id}/pay", [
            'amount' => 600000,
            'payment_method' => 'bank_transfer'
        ])->assertStatus(200);

        $this->assertDatabaseHas('account_payables', [
            'id' => $payable->id,
            'amount_due' => 400000,
            'status' => 'partial'
        ]);
    }
    public function test_receivables_search_is_case_insensitive()
    {
        $order = SalesOrder::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'customer_id' => $this->customer->id,
            'user_id' => $this->user->id,
            'order_number' => 'SO-UPPERCASE-01',
            'created_at' => now(),
            'subtotal' => 100000,
            'total_amount' => 100000,
            'payment_status' => 'unpaid',
            'order_status' => 'confirmed',
            'source' => 'b2b'
        ]);

        ReportService::recordSalesCredit($order);

        // Search with lowercase "uppercase" should find "SO-UPPERCASE-01"
        $response = $this->getJson("/api/report/receivables?q=uppercase");

        $response->assertStatus(200)
            ->assertJsonFragment(['reference_number' => 'SO-UPPERCASE-01']);
            
        // Search with mixed case "cReDiT" should find "Credit Customer"
        $response = $this->getJson("/api/report/receivables?q=cReDiT");

        $response->assertStatus(200)
            ->assertJsonFragment(['name' => 'Credit Customer']);
    }

    public function test_receivables_default_sorting_by_closest_due_date()
    {
        // Clear existing receivables
        AccountReceivable::query()->delete();

        // Create receivable with due date tomorrow
        AccountReceivable::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'customer_id' => $this->customer->id,
            'source_type' => 'manual',
            'source_id' => null,
            'reference_number' => 'REF-TOMORROW',
            'total_amount' => 100000,
            'amount_due' => 100000,
            'status' => 'unpaid',
            'due_date' => now()->addDays(1)->toDateString(),
        ]);

        // Create receivable with due date in 5 days
        AccountReceivable::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'customer_id' => $this->customer->id,
            'source_type' => 'manual',
            'source_id' => null,
            'reference_number' => 'REF-5DAYS',
            'total_amount' => 200000,
            'amount_due' => 200000,
            'status' => 'unpaid',
            'due_date' => now()->addDays(5)->toDateString(),
        ]);

        // Create receivable with due date today
        AccountReceivable::create([
            'tenant_id' => $this->tenant->id,
            'outlet_id' => $this->outlet->id,
            'customer_id' => $this->customer->id,
            'source_type' => 'manual',
            'source_id' => null,
            'reference_number' => 'REF-TODAY',
            'total_amount' => 300000,
            'amount_due' => 300000,
            'status' => 'unpaid',
            'due_date' => now()->toDateString(),
        ]);

        // 1. Assert default listing is sorted by closest due date first (asc)
        // Expected order: REF-TODAY, REF-TOMORROW, REF-5DAYS
        $response = $this->getJson("/api/report/receivables");
        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(3, $data);
        $this->assertEquals('REF-TODAY', $data[0]['reference_number']);
        $this->assertEquals('REF-TOMORROW', $data[1]['reference_number']);
        $this->assertEquals('REF-5DAYS', $data[2]['reference_number']);

        // 2. Assert explicit desc ordering is respected
        // Expected order: REF-5DAYS, REF-TOMORROW, REF-TODAY
        $responseDesc = $this->getJson("/api/report/receivables?order=desc");
        $responseDesc->assertStatus(200);
        $dataDesc = $responseDesc->json('data');

        $this->assertEquals('REF-5DAYS', $dataDesc[0]['reference_number']);
        $this->assertEquals('REF-TOMORROW', $dataDesc[1]['reference_number']);
        $this->assertEquals('REF-TODAY', $dataDesc[2]['reference_number']);
    }
}

