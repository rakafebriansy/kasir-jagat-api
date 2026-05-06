<?php

namespace App\Modules\Report\database\seeders;

use App\Modules\Core\Models\Tenant;
use App\Modules\Partner\Models\Customer;
use App\Modules\Report\Models\AccountReceivable;
use App\Modules\Report\Models\ReportPayment;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Database\Seeder;

class ReportSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
        if (!$tenant) return;

        $outlet = \App\Modules\Core\Models\Outlet::where('tenant_id', $tenant->id)->first();
        if (!$outlet) return;

        $customer = Customer::where('tenant_id', $tenant->id)->first();
        if (!$customer) return;

        // Find some unpaid sales orders from SalesSeeder
        $orders = SalesOrder::where('tenant_id', $tenant->id)
            ->where('payment_status', 'unpaid')
            ->limit(5)
            ->get();

        foreach ($orders as $order) {
            // Recalculate if not present (usually handled by ReportService in real flow)
            $receivable = AccountReceivable::updateOrCreate(
                ['source_id' => $order->id],
                [
                    'tenant_id' => $tenant->id,
                    'outlet_id' => $order->outlet_id ?? $outlet->id,
                    'customer_id' => $order->customer_id ?? $customer->id,
                    'source_type' => 'sales_order',
                    'reference_number' => $order->order_number,
                    'total_amount' => $order->total_amount,
                    'amount_due' => $order->total_amount,
                    'status' => 'unpaid',
                    'due_date' => now()->addDays(14),
                ]
            );

            // Simulate a partial payment
            $paymentAmount = round($order->total_amount * 0.4, 2);
            
            ReportPayment::create([
                'tenant_id' => $tenant->id,
                'type' => 'receivable',
                'receivable_id' => $receivable->id,
                'payment_method' => 'cash',
                'amount' => $paymentAmount,
                'payment_date' => now()->toDateString(),
                'notes' => 'Cicilan pertama dari seeder'
            ]);

            $receivable->update([
                'amount_due' => $order->total_amount - $paymentAmount,
                'status' => 'partial'
            ]);

            $order->update(['payment_status' => 'partial']);
        }

        // 2. Seed Manual AR/AP with Notes
        $supplier = \App\Modules\Partner\Models\Supplier::where('tenant_id', $tenant->id)->first();
        
        if ($customer) {
            AccountReceivable::create([
                'tenant_id' => $tenant->id,
                'outlet_id' => $outlet->id,
                'customer_id' => $customer->id,
                'source_type' => 'b2b',
                'source_id' => null,
                'reference_number' => 'MANUAL-AR-' . time(),
                'total_amount' => 500000,
                'amount_due' => 500000,
                'status' => 'unpaid',
                'due_date' => now()->addDays(30),
                'notes' => 'Piutang manual hasil migrasi seeder.'
            ]);
        }

        if ($supplier) {
            \App\Modules\Report\Models\AccountPayable::create([
                'tenant_id' => $tenant->id,
                'outlet_id' => $outlet->id,
                'supplier_id' => $supplier->id,
                'source_type' => 'b2b',
                'source_id' => null,
                'reference_number' => 'MANUAL-AP-' . time(),
                'total_amount' => 1000000,
                'amount_due' => 1000000,
                'status' => 'unpaid',
                'due_date' => now()->addDays(30),
                'notes' => 'Hutang manual hasil migrasi seeder.'
            ]);
        }
    }
}
