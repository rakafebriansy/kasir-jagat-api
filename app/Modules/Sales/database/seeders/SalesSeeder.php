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
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SalesSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
        if (!$tenant) return;

        $outlet = Outlet::where('tenant_id', $tenant->id)->first();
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

        // 2. Seed 30 Transactions with varied payment methods
        for ($i = 1; $i <= 30; $i++) {
            $randomItems = $items->random(rand(1, 3));
            $subtotal = 0;
            
            // Variasi metode pembayaran
            $method = ['cash', 'cash', 'qris', 'transfer', 'tempo'][rand(0, 4)];
            $isPaid = $method !== 'tempo';
            
            $order = SalesOrder::create([
                'tenant_id' => $tenant->id,
                'outlet_id' => $outlet->id,
                'customer_id' => $customer?->id,
                'user_id' => $user->id,
                'order_number' => ($method === 'tempo' ? 'B2B/' : 'POS/') . date('Ymd') . '/' . strtoupper(Str::random(6)),
                'created_at' => now()->subHours(rand(1, 48)),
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
                
                $qty = rand(1, 5);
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
                    'total_price' => $lineTotal
                ]);

                // Update stock loosely in seeder
                Stock::where([
                    'outlet_id' => $outlet->id,
                    'item_id' => $item->id,
                    'item_variant_id' => $variant ? $variant->id : null
                ])->decrement('quantity', $qty);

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
                    'date' => $order->created_at,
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
                    'payment_date' => $order->created_at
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
                    'due_date' => now()->addDays(30)
                ]);
            }
        }
    }
}
