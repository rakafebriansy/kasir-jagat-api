<?php

namespace App\Modules\Report\database\seeders;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\Inventory\Models\StockInbound;
use App\Modules\MasterData\Models\ItemVariant;
use App\Modules\Partner\Models\Customer;
use App\Modules\Partner\Models\Supplier;
use App\Modules\Report\Models\AccountPayable;
use App\Modules\Report\Models\AccountReceivable;
use App\Modules\Report\Models\ReportPayment;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderLine;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReportAndHistorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
        if (!$tenant) {
            $this->command->warn('Tenant PT Grosir Nusantara not found. Skipping ReportAndHistorySeeder.');
            return;
        }

        $outlet = Outlet::where('tenant_id', $tenant->id)->first();
        $user = User::where('tenant_id', $tenant->id)->first();
        $customers = Customer::where('tenant_id', $tenant->id)->get();
        $suppliers = Supplier::where('tenant_id', $tenant->id)->get();
        $variants = ItemVariant::whereHas('item', function ($q) use ($tenant) {
            $q->where('tenant_id', $tenant->id);
        })->get();

        if ($variants->isEmpty()) {
            $this->command->warn('No item variants found. Skipping ReportAndHistorySeeder.');
            return;
        }

        if ($customers->isEmpty()) {
            $this->command->warn('No customers found. Skipping ReportAndHistorySeeder.');
            return;
        }

        // 1. Generate Sales History for the last 30 days
        $startDate = Carbon::now()->subDays(30);
        $endDate = Carbon::now();

        for ($date = clone $startDate; $date->lte($endDate); $date->addDay()) {
            // Generate 2 to 6 orders per day
            $numOrders = rand(2, 6);
            
            for ($i = 0; $i < $numOrders; $i++) {
                $customer = $customers->random();
                $randomVariants = $variants->random(rand(1, min(4, $variants->count())));
                $subtotal = 0;

                // Randomize payment status: 70% paid, 20% partial, 10% unpaid
                $randStatus = rand(1, 10);
                if ($randStatus <= 7) {
                    $paymentStatus = 'paid';
                } elseif ($randStatus <= 9) {
                    $paymentStatus = 'partial';
                } else {
                    $paymentStatus = 'unpaid';
                }

                $order = SalesOrder::create([
                    'tenant_id' => $tenant->id,
                    'outlet_id' => $outlet->id,
                    'customer_id' => $customer->id,
                    'user_id' => $user->id,
                    'order_number' => 'SO/' . $date->format('Ymd') . '/' . strtoupper(Str::random(6)),
                    'created_at' => $date,
                    'subtotal' => 0,
                    'discount_amount' => 0,
                    'total_amount' => 0,
                    'payment_status' => $paymentStatus,
                    'order_status' => 'confirmed',
                    'source' => 'pos'
                ]);

                foreach ($randomVariants as $variant) {
                    $qty = rand(1, 5);
                    $price = $variant->selling_price;
                    $lineTotal = $qty * $price;
                    $subtotal += $lineTotal;

                    SalesOrderLine::create([
                        'sales_order_id' => $order->id,
                        'item_id' => $variant->item_id,
                        'item_variant_id' => $variant->id,
                        'item_name' => $variant->item->name ?? 'Item',
                        'variant_name' => $variant->name,
                        'quantity' => $qty,
                        'price_unit' => $price,
                        'cost_price' => $variant->cost_price,
                        'total_price' => $lineTotal
                    ]);
                }

                $order->update([
                    'subtotal' => $subtotal,
                    'total_amount' => $subtotal
                ]);

                // Handle Payments and AR
                if ($paymentStatus === 'paid') {
                    Payment::create([
                        'tenant_id' => $tenant->id,
                        'sales_order_id' => $order->id,
                        'payment_method' => 'cash',
                        'amount' => $subtotal,
                        'payment_date' => $order->created_at
                    ]);
                } else {
                    $amountPaid = $paymentStatus === 'partial' ? round($subtotal * 0.4, 2) : 0;
                    
                    if ($amountPaid > 0) {
                        Payment::create([
                            'tenant_id' => $tenant->id,
                            'sales_order_id' => $order->id,
                            'payment_method' => 'cash',
                            'amount' => $amountPaid,
                            'payment_date' => $order->created_at
                        ]);
                    }

                    // Create AR
                    AccountReceivable::create([
                        'tenant_id' => $tenant->id,
                        'outlet_id' => $outlet->id,
                        'customer_id' => $customer->id,
                        'source_type' => 'sales_order',
                        'source_id' => $order->id,
                        'reference_number' => $order->order_number,
                        'total_amount' => $subtotal,
                        'amount_due' => $subtotal - $amountPaid,
                        'status' => $paymentStatus,
                        'due_date' => Carbon::parse($order->created_at)->addDays(14)->toDateString(),
                    ]);
                }
            }
        }

        // 2. Generate Account Payables (Debt to Suppliers) from existing Inbounds
        $inbounds = StockInbound::where('tenant_id', $tenant->id)->with('lines.variant')->get();
        if ($inbounds->isNotEmpty()) {
            foreach ($inbounds as $index => $inbound) {
                // Assume 40% of inbounds are on credit
                if ($index % 5 < 2) {
                    $totalAmount = 0;
                    foreach ($inbound->lines as $line) {
                        // Cost is usually lower than selling price
                        $cost = $line->variant?->cost_price ? $line->variant->cost_price : ($line->variant?->selling_price ? $line->variant->selling_price * 0.8 : 10000);
                        $totalAmount += $line->quantity * $cost;
                    }

                    if ($totalAmount === 0) $totalAmount = rand(500000, 2000000);

                    $status = rand(0, 1) ? 'unpaid' : 'partial';
                    $amountPaid = $status === 'partial' ? round($totalAmount * 0.5, 2) : 0;

                    $payable = AccountPayable::create([
                        'tenant_id' => $tenant->id,
                        'outlet_id' => $outlet->id,
                        'supplier_id' => $inbound->supplier_id ?? ($suppliers->isNotEmpty() ? $suppliers->random()->id : null),
                        'source_type' => 'inbound',
                        'source_id' => $inbound->id,
                        'reference_number' => $inbound->reference_number,
                        'total_amount' => $totalAmount,
                        'amount_due' => $totalAmount - $amountPaid,
                        'status' => $status,
                        'due_date' => Carbon::parse($inbound->inbound_date)->addDays(30)->toDateString(),
                    ]);

                    if ($amountPaid > 0) {
                        ReportPayment::create([
                            'tenant_id' => $tenant->id,
                            'type' => 'payable',
                            'payable_id' => $payable->id,
                            'payment_method' => 'bank_transfer',
                            'amount' => $amountPaid,
                            'payment_date' => $inbound->inbound_date,
                            'notes' => 'Pembayaran awal seeder'
                        ]);
                    }
                }
            }
        }
    }
}
