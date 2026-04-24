<?php

namespace App\Modules\Inventory\database\seeders;

use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\Inventory\Models\Stock;
use App\Modules\Inventory\Models\StockAdjustment;
use App\Modules\Inventory\Models\StockAdjustmentLine;
use App\Modules\Inventory\Models\StockHistory;
use App\Modules\Inventory\Models\StockInbound;
use App\Modules\Inventory\Models\StockInboundLine;
use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use App\Modules\Partner\Models\Supplier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
        if (!$tenant) return;

        $outlet = Outlet::where('tenant_id', $tenant->id)->first();
        if (!$outlet) return;

        $supplier = Supplier::where('tenant_id', $tenant->id)->first();
        
        $variants = ItemVariant::whereHas('item', function($q) use ($tenant) {
            $q->where('tenant_id', $tenant->id);
        })->get();

        if ($variants->isEmpty()) return;

        // 1. Seed Inbounds (Kulakan)
        for ($i = 1; $i <= 20; $i++) {
            $inbound = StockInbound::create([
                'tenant_id' => $tenant->id,
                'outlet_id' => $outlet->id,
                'supplier_id' => $supplier?->id,
                'reference_number' => 'INB/' . date('Ymd') . '/' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'inbound_date' => now()->subDays(rand(1, 30)),
                'notes' => 'Seeded Inbound ' . $i,
            ]);

            // Randomly pick 1-5 variants per inbound
            $randomVariants = $variants->random(rand(1, 5));
            foreach ($randomVariants as $variant) {
                $qty = rand(10, 100);
                
                StockInboundLine::create([
                    'stock_inbound_id' => $inbound->id,
                    'item_id' => $variant->item_id,
                    'item_variant_id' => $variant->id,
                    'quantity' => $qty,
                    'cost_price' => $variant->base_price * 0.9, // assume 10% lower cost
                ]);

                // Update Stock
                $stock = Stock::firstOrNew([
                    'tenant_id' => $tenant->id,
                    'outlet_id' => $outlet->id,
                    'item_id' => $variant->item_id,
                    'item_variant_id' => $variant->id,
                ]);
                $stock->quantity += $qty;
                $stock->save();

                // History
                StockHistory::create([
                    'tenant_id' => $tenant->id,
                    'outlet_id' => $outlet->id,
                    'item_id' => $variant->item_id,
                    'item_variant_id' => $variant->id,
                    'quantity_change' => $qty,
                    'reference_type' => 'inbound',
                    'reference_id' => $inbound->id,
                    'date' => $inbound->inbound_date,
                ]);
            }
        }

        // 2. Seed Adjustments (Opname)
        for ($i = 1; $i <= 5; $i++) {
            $adjustment = StockAdjustment::create([
                'tenant_id' => $tenant->id,
                'outlet_id' => $outlet->id,
                'adjustment_date' => now(),
                'reason' => 'Monthly Opname ' . $i,
                'notes' => 'Seeded Adjustment ' . $i,
            ]);

            $randomVariants = $variants->random(rand(1, 3));
            foreach ($randomVariants as $variant) {
                $stock = Stock::where([
                    'outlet_id' => $outlet->id,
                    'item_id' => $variant->item_id,
                    'item_variant_id' => $variant->id,
                ])->first();

                $prevQty = $stock?->quantity ?? 0;
                $checkedQty = max(0, $prevQty + rand(-5, 5)); // shift randomly
                $variance = $checkedQty - $prevQty;

                StockAdjustmentLine::create([
                    'stock_adjustment_id' => $adjustment->id,
                    'item_id' => $variant->item_id,
                    'item_variant_id' => $variant->id,
                    'prev_quantity' => $prevQty,
                    'checked_quantity' => $checkedQty,
                    'variance' => $variance,
                ]);

                if ($stock) {
                    $stock->quantity = $checkedQty;
                    $stock->save();
                }

                if ($variance != 0) {
                    StockHistory::create([
                        'tenant_id' => $tenant->id,
                        'outlet_id' => $outlet->id,
                        'item_id' => $variant->item_id,
                        'item_variant_id' => $variant->id,
                        'quantity_change' => $variance,
                        'reference_type' => 'adjustment',
                        'reference_id' => $adjustment->id,
                        'date' => $adjustment->adjustment_date,
                    ]);
                }
            }
        }

        // 3. Seed Outbounds (Sales/Deductions)
        for ($i = 1; $i <= 10; $i++) {
            $outbound = \App\Modules\Inventory\Models\StockOutbound::create([
                'tenant_id' => $tenant->id,
                'outlet_id' => $outlet->id,
                'reference_number' => 'OUT/' . date('Ymd') . '/' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'outbound_date' => now()->subDays(rand(1, 10)),
                'type' => 'sale',
                'notes' => 'Seeded Outbound ' . $i,
            ]);

            $randomVariants = $variants->random(rand(1, 3));
            foreach ($randomVariants as $variant) {
                $qty = rand(1, 5);
                
                \App\Modules\Inventory\Models\StockOutboundLine::create([
                    'stock_outbound_id' => $outbound->id,
                    'item_id' => $variant->item_id,
                    'item_variant_id' => $variant->id,
                    'quantity' => $qty,
                    'price_unit' => $variant->base_price,
                ]);

                // Update Stock
                $stock = Stock::where([
                    'outlet_id' => $outlet->id,
                    'item_id' => $variant->item_id,
                    'item_variant_id' => $variant->id,
                ])->first();

                if ($stock) {
                    $stock->decrement('quantity', $qty);
                }

                // History
                StockHistory::create([
                    'tenant_id' => $tenant->id,
                    'outlet_id' => $outlet->id,
                    'item_id' => $variant->item_id,
                    'item_variant_id' => $variant->id,
                    'quantity_change' => -$qty,
                    'reference_type' => 'sale',
                    'reference_id' => $outbound->id,
                    'date' => $outbound->outbound_date,
                ]);
            }
        }
    }
}
