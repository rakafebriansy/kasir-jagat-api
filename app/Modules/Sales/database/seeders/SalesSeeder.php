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

        $variants = ItemVariant::whereHas('item', function($q) use ($tenant) {
            $q->where('tenant_id', $tenant->id);
        })->get();

        foreach ($variants as $variant) {
            PricelistItem::create([
                'pricelist_id' => $pricelist->id,
                'item_id' => $variant->item_id,
                'item_variant_id' => $variant->id,
                'price' => $variant->selling_price * 0.9 // 10% discount for VIP
            ]);
        }

        // 2. Seed 20 POS Transactions
        for ($i = 1; $i <= 20; $i++) {
            $randomVariants = $variants->random(rand(1, 3));
            $subtotal = 0;
            
            $order = SalesOrder::create([
                'tenant_id' => $tenant->id,
                'outlet_id' => $outlet->id,
                'customer_id' => $customer?->id,
                'user_id' => $user->id,
                'order_number' => 'POS/' . date('Ymd') . '/' . strtoupper(Str::random(6)),
                'datetime' => now()->subHours(rand(1, 48)),
                'subtotal' => 0,
                'discount_amount' => 0,
                'total_amount' => 0,
                'payment_status' => 'paid',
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
                    'quantity' => $qty,
                    'price_unit' => $price,
                    'total_price' => $lineTotal
                ]);

                // Update stock loosely in seeder
                Stock::where([
                    'outlet_id' => $outlet->id,
                    'item_id' => $variant->item_id,
                    'item_variant_id' => $variant->id
                ])->decrement('quantity', $qty);

                \App\Modules\Inventory\Models\StockHistory::create([
                    'tenant_id' => $tenant->id,
                    'outlet_id' => $outlet->id,
                    'item_id' => $variant->item_id,
                    'item_variant_id' => $variant->id,
                    'quantity_change' => -$qty,
                    'reference_type' => 'sales',
                    'reference_id' => $order->id,
                    'date' => $order->datetime,
                ]);
            }

            $cashAmount = ceil($subtotal / 50000) * 50000;
            if ($cashAmount < $subtotal) $cashAmount += 50000;
            
            $order->update([
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'cash_amount' => $cashAmount,
                'change_amount' => $cashAmount - $subtotal
            ]);

            Payment::create([
                'tenant_id' => $tenant->id,
                'sales_order_id' => $order->id,
                'payment_method' => 'cash',
                'amount' => $subtotal,
                'payment_date' => $order->datetime
            ]);
        }
    }
}
