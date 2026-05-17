<?php

namespace App\Modules\Sales\database\seeders;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\Inventory\Models\Stock;
use App\Modules\Partner\Models\Customer;
use App\Modules\Sales\Models\Pricelist;
use App\Modules\Sales\Models\PricelistItem;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderLine;
use App\Modules\Sales\Models\Payment;
use App\Modules\MasterData\Models\ItemVariant;
use App\Modules\MasterData\Models\Item;
use App\Modules\Inventory\Models\StockInbound;
use App\Modules\Inventory\Models\StockInboundLine;
use App\Modules\Inventory\Models\StockAdjustment;
use App\Modules\Inventory\Models\StockAdjustmentLine;
use App\Modules\Partner\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SalesSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
        if (!$tenant) return;

        $outlet = Outlet::where('tenant_id', $tenant->id)->where('name', 'Cabang Sidoarjo')->first();
        if (!$outlet) {
            $outlet = Outlet::where('tenant_id', $tenant->id)->first();
        }
        if (!$outlet) return;

        $user = User::where('tenant_id', $tenant->id)->first();
        $customer = Customer::where('tenant_id', $tenant->id)->first();

        // 1. Create Pricelists
        $pricelist = Pricelist::create([
            'tenant_id' => $tenant->id,
            'name' => 'Reseller VIP',
            'is_active' => true
        ]);

        $items = Item::with('variants')->where('tenant_id', $tenant->id)->get();

        foreach ($items as $item) {
            if ($item->variants->isNotEmpty()) {
                foreach ($item->variants as $variant) {
                    PricelistItem::create([
                        'pricelist_id' => $pricelist->id,
                        'item_id' => $item->id,
                        'item_variant_id' => $variant->id,
                        'price' => $variant->selling_price * 0.9 // 10% discount for VIP
                    ]);
                }
            } else {
                PricelistItem::create([
                    'pricelist_id' => $pricelist->id,
                    'item_id' => $item->id,
                    'item_variant_id' => null,
                    'price' => $item->selling_price * 0.9 // 10% discount for VIP
                ]);
            }
        }

        // 1.5. Initialize high stock for Sidoarjo
        $this->command->info("Initializing base stock (10,000) for all items in Cabang Sidoarjo...");
        foreach ($items as $item) {
            if ($item->variants->isNotEmpty()) {
                foreach ($item->variants as $variant) {
                    Stock::updateOrCreate([
                        'tenant_id' => $tenant->id,
                        'outlet_id' => $outlet->id,
                        'item_id' => $item->id,
                        'item_variant_id' => $variant->id,
                    ], [
                        'quantity' => 10000
                    ]);
                }
            } else {
                Stock::updateOrCreate([
                    'tenant_id' => $tenant->id,
                    'outlet_id' => $outlet->id,
                    'item_id' => $item->id,
                    'item_variant_id' => null,
                ], [
                    'quantity' => 10000
                ]);
            }
        }

        $supplier = Supplier::where('tenant_id', $tenant->id)->first();
        if (!$supplier) {
            $supplier = Supplier::create([
                'tenant_id' => $tenant->id,
                'name' => 'Supplier Utama Sidoarjo',
                'contact_person' => 'Bpk. Budi'
            ]);
        }

        // 2. Seed 5 Years of Transactions for Cabang Sidoarjo
        // Toggle simulation data to keep CI/CD / migrations fast.
        // Set to true to seed thousands of transactions (5 years of history).
        $seedSimulationData = false;

        $startDate = $seedSimulationData ? \Carbon\Carbon::now()->subYears(5) : \Carbon\Carbon::now()->subDays(3);
        $endDate = \Carbon\Carbon::now();

        $this->command->info("Seeding transactions for Cabang Sidoarjo from " . $startDate->toDateString() . " to " . $endDate->toDateString());

        $totalSeeded = 0;
        
        // Disable foreign key checks for speed if needed, but here we'll just use transactions
        \Illuminate\Support\Facades\DB::beginTransaction();

        try {
            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                // Semakin baru tahunnya, semakin banyak transaksinya (pertumbuhan bisnis)
                $yearsAgo = $date->diffInYears($endDate);
                $minTx = $yearsAgo > 2 ? 1 : 2;
                $maxTx = $yearsAgo > 2 ? 3 : 8;
                
                $numTransactions = rand($minTx, $maxTx);
                
                for ($j = 0; $j < $numTransactions; $j++) {
                    $randomItems = $items->random(rand(1, 4));
                    $subtotal = 0;
                    
                    // Variasi metode pembayaran
                    $method = ['cash', 'cash', 'cash', 'qris', 'qris', 'transfer', 'tempo'][rand(0, 6)];
                    $isPaid = $method !== 'tempo';
                    
                    // Generate random time for the day
                    $transactionTime = $date->copy()->setHour(rand(8, 21))->setMinute(rand(0, 59));
                    
                    $order = SalesOrder::create([
                        'tenant_id' => $tenant->id,
                        'outlet_id' => $outlet->id,
                        'customer_id' => $customer?->id,
                        'user_id' => $user->id,
                        'order_number' => ($method === 'tempo' ? 'B2B/' : 'POS/') . $transactionTime->format('Ymd') . '/' . strtoupper(Str::random(6)),
                        'created_at' => $transactionTime,
                        'updated_at' => $transactionTime,
                        'subtotal' => 0,
                        'discount_amount' => 0,
                        'total_amount' => 0,
                        'payment_status' => $isPaid ? 'paid' : 'unpaid',
                        'order_status' => 'confirmed',
                        'source' => $method === 'tempo' ? 'b2b' : 'pos',
                        'payment_method' => $method,
                        'gross_profit' => 0,
                    ]);

                    $totalCost = 0;
                    foreach ($randomItems as $item) {
                        $variant = $item->variants->isNotEmpty() ? $item->variants->random() : null;
                        
                        $qty = rand(1, 10);
                        $price = $variant ? $variant->selling_price : $item->selling_price;
                        $cost = $variant ? ($variant->cost_price ?? $item->cost_price ?? 0) : ($item->cost_price ?? 0);
                        $lineTotal = $qty * $price;
                        $subtotal += $lineTotal;
                        $totalCost += $qty * $cost;

                        SalesOrderLine::create([
                            'sales_order_id' => $order->id,
                            'item_id' => $item->id,
                            'item_variant_id' => $variant ? $variant->id : null,
                            'item_name' => $item->name,
                            'variant_name' => $variant ? $variant->name : null,
                            'quantity' => $qty,
                            'price_unit' => $price,
                            'cost_price' => $cost,
                            'total_price' => $lineTotal,
                            'created_at' => $transactionTime,
                            'updated_at' => $transactionTime,
                        ]);

                        // Update stock loosely in seeder
                        $stock = Stock::where([
                            'outlet_id' => $outlet->id,
                            'item_id' => $item->id,
                            'item_variant_id' => $variant ? $variant->id : null,
                        ])->first();

                        if ($stock) {
                            $stock->decrement('quantity', $qty);
                        } else {
                            Stock::create([
                                'tenant_id' => $tenant->id,
                                'outlet_id' => $outlet->id,
                                'item_id' => $item->id,
                                'item_variant_id' => $variant ? $variant->id : null,
                                'quantity' => -$qty,
                            ]);
                        }

                        \App\Modules\Inventory\Models\StockHistory::create([
                            'tenant_id' => $tenant->id,
                            'outlet_id' => $outlet->id,
                            'item_id' => $item->id,
                            'item_variant_id' => $variant ? $variant->id : null,
                            'item_name' => $item->name,
                            'variant_name' => $variant ? $variant->name : null,
                            'quantity_change' => -$qty,
                            'reference_type' => 'sales',
                            'reference_id' => $order->id,
                            'cost_price' => $cost,
                            'date' => $transactionTime,
                            'created_at' => $transactionTime,
                            'updated_at' => $transactionTime,
                        ]);
                    }

                    $order->update([
                        'subtotal' => $subtotal,
                        'total_amount' => $subtotal,
                        'gross_profit' => $subtotal - $totalCost,
                    ]);

                    if ($method === 'cash') {
                        $cashAmount = ceil($subtotal / 50000) * 50000;
                        if ($cashAmount < $subtotal) $cashAmount += 50000;
                        $order->update([
                            'cash_amount' => $cashAmount,
                            'change_amount' => $cashAmount - $subtotal
                        ]);
                    }

                    if ($isPaid) {
                        Payment::create([
                            'tenant_id' => $tenant->id,
                            'sales_order_id' => $order->id,
                            'payment_method' => $method,
                            'amount' => $subtotal,
                            'payment_date' => $transactionTime,
                            'created_at' => $transactionTime,
                            'updated_at' => $transactionTime,
                        ]);
                    } else {
                        // Create Receivable for tempo
                        \App\Modules\Report\Models\AccountReceivable::create([
                            'tenant_id' => $tenant->id,
                            'outlet_id' => $outlet->id,
                            'customer_id' => $customer->id,
                            'source_type' => 'sales_order',
                            'source_id' => $order->id,
                            'reference_number' => $order->order_number,
                            'total_amount' => $subtotal,
                            'amount_due' => $subtotal,
                            'status' => 'unpaid',
                            'due_date' => $transactionTime->copy()->addDays(30),
                            'created_at' => $transactionTime,
                            'updated_at' => $transactionTime,
                        ]);
                    }
                    $totalSeeded++;
                }

                // 3. Simulasikan Inbound (Stok Masuk) setiap hari Senin
                if ($date->dayOfWeek === \Carbon\Carbon::MONDAY) {
                    $inboundItems = $items->random(rand(2, 5));
                    $inbound = StockInbound::create([
                        'tenant_id' => $tenant->id,
                        'outlet_id' => $outlet->id,
                        'supplier_id' => $supplier->id,
                        'reference_number' => 'INB/' . $date->format('Ymd') . '/' . strtoupper(Str::random(4)),
                        'inbound_date' => $date,
                        'notes' => 'Restock mingguan otomatis',
                        'subtotal' => 0,
                        'total_amount' => 0,
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]);

                    $inboundTotal = 0;
                    foreach ($inboundItems as $it) {
                        $v = $it->variants->isNotEmpty() ? $it->variants->random() : null;
                        $inQty = rand(100, 500);
                        $inCost = $v ? ($v->cost_price ?? $it->cost_price ?? 0) : ($it->cost_price ?? 0);
                        
                        StockInboundLine::create([
                            'stock_inbound_id' => $inbound->id,
                            'item_id' => $it->id,
                            'item_variant_id' => $v ? $v->id : null,
                            'item_name' => $it->name,
                            'variant_name' => $v ? $v->name : null,
                            'quantity' => $inQty,
                            'cost_price' => $inCost,
                            'created_at' => $date,
                            'updated_at' => $date,
                        ]);

                        $inboundTotal += ($inQty * $inCost);

                        // Update Stock
                        $st = Stock::where([
                            'outlet_id' => $outlet->id,
                            'item_id' => $it->id,
                            'item_variant_id' => $v ? $v->id : null,
                        ])->first();
                        
                        if ($st) {
                            $st->increment('quantity', $inQty);
                        } else {
                            Stock::create([
                                'tenant_id' => $tenant->id,
                                'outlet_id' => $outlet->id,
                                'item_id' => $it->id,
                                'item_variant_id' => $v ? $v->id : null,
                                'quantity' => $inQty,
                            ]);
                        }

                        // Stock History
                        \App\Modules\Inventory\Models\StockHistory::create([
                            'tenant_id' => $tenant->id,
                            'outlet_id' => $outlet->id,
                            'item_id' => $it->id,
                            'item_variant_id' => $v ? $v->id : null,
                            'item_name' => $it->name,
                            'variant_name' => $v ? $v->name : null,
                            'quantity_change' => $inQty,
                            'reference_type' => 'inbound',
                            'reference_id' => $inbound->id,
                            'cost_price' => $inCost,
                            'date' => $date,
                            'created_at' => $date,
                            'updated_at' => $date,
                        ]);
                    }
                    $inbound->update(['subtotal' => $inboundTotal, 'total_amount' => $inboundTotal]);
                }

                // 4. Simulasikan Adjustment (Penyesuaian) setiap tanggal 15
                if ($date->day === 15) {
                    $adjItems = $items->random(rand(1, 2));
                    $adj = StockAdjustment::create([
                        'tenant_id' => $tenant->id,
                        'outlet_id' => $outlet->id,
                        'adjustment_date' => $date,
                        'reason' => 'Stock Opname Bulanan',
                        'notes' => 'Penyesuaian rutin seeder',
                        'subtotal' => 0,
                        'total_amount' => 0,
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]);

                    foreach ($adjItems as $it) {
                        $v = $it->variants->isNotEmpty() ? $it->variants->random() : null;
                        $st = Stock::where([
                            'outlet_id' => $outlet->id,
                            'item_id' => $it->id,
                            'item_variant_id' => $v ? $v->id : null,
                        ])->first();
                        
                        if ($st) {
                            $variance = rand(-5, -1); // Simulasi kehilangan/kerusakan kecil
                            $prevQty = $st->quantity;
                            
                            StockAdjustmentLine::create([
                                'stock_adjustment_id' => $adj->id,
                                'item_id' => $it->id,
                                'item_variant_id' => $v ? $v->id : null,
                                'item_name' => $it->name,
                                'variant_name' => $v ? $v->name : null,
                                'prev_quantity' => $prevQty,
                                'checked_quantity' => $prevQty + $variance,
                                'variance' => $variance,
                                'cost_price' => $v ? ($v->cost_price ?? $it->cost_price ?? 0) : ($it->cost_price ?? 0),
                                'created_at' => $date,
                                'updated_at' => $date,
                            ]);

                            $st->increment('quantity', $variance);

                            // Stock History
                            \App\Modules\Inventory\Models\StockHistory::create([
                                'tenant_id' => $tenant->id,
                                'outlet_id' => $outlet->id,
                                'item_id' => $it->id,
                                'item_variant_id' => $v ? $v->id : null,
                                'item_name' => $it->name,
                                'variant_name' => $v ? $v->name : null,
                                'quantity_change' => $variance,
                                'reference_type' => 'adjustment',
                                'reference_id' => $adj->id,
                                'cost_price' => $v ? ($v->cost_price ?? $it->cost_price ?? 0) : ($it->cost_price ?? 0),
                                'date' => $date,
                                'created_at' => $date,
                                'updated_at' => $date,
                            ]);
                        }
                    }
                }
                
                if ($totalSeeded % 500 === 0) {
                    $this->command->info("Seeded $totalSeeded transactions...");
                }
            }
            \Illuminate\Support\Facades\DB::commit();
            $this->command->info("Final total: $totalSeeded transactions seeded successfully.");
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            $this->command->error("Seeding failed: " . $e->getMessage());
            throw $e;
        }
    }
}
