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

        $outlets = Outlet::where('tenant_id', $tenant->id)->get();
        if ($outlets->isEmpty()) return;

        $supplier = Supplier::where('tenant_id', $tenant->id)->first();
        
        $variants = ItemVariant::whereHas('item', function($q) use ($tenant) {
            $q->where('tenant_id', $tenant->id);
        })->get();

        if ($variants->isEmpty()) return;

        foreach ($outlets as $outlet) {
            $isSidoarjo = $outlet->name === 'Cabang Sidoarjo';
            
            // 1. Seed Inbounds (Kulakan)
            // Sidoarjo gets fewer inbounds (5-10) vs Surabaya (20)
            $inboundCount = $isSidoarjo ? rand(5, 10) : 20;

            for ($i = 1; $i <= $inboundCount; $i++) {
                $inbound = StockInbound::create([
                    'tenant_id' => $tenant->id,
                    'outlet_id' => $outlet->id,
                    'supplier_id' => $supplier?->id,
                    'reference_number' => 'INB/' . $outlet->id . '/' . date('Ymd') . '/' . str_pad($i, 3, '0', STR_PAD_LEFT),
                    'inbound_date' => now()->subDays(rand(1, 30)),
                    'notes' => 'Seeded Inbound ' . $i . ' for ' . $outlet->name,
                ]);

                // Sidoarjo only picks 1-3 variants per inbound, making it less complete
                $variantPickCount = $isSidoarjo ? rand(1, 3) : rand(1, 5);
                $randomVariants = $variants->random($variantPickCount);

                foreach ($randomVariants as $variant) {
                    // For Sidoarjo, 30% chance to skip some items entirely or set very low stock
                    if ($isSidoarjo && rand(1, 10) > 7) continue;

                    $qty = rand(10, 100);
                    
                    StockInboundLine::create([
                        'stock_inbound_id' => $inbound->id,
                        'item_id' => $variant->item_id,
                        'item_variant_id' => $variant->id,
                        'quantity' => $qty,
                        'cost_price' => (float) ($variant->item->cost_price ?? 0),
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

            // 2. Seed Adjustments (Opname) - only if there's stock
            $adjustmentCount = $isSidoarjo ? 2 : 5;
            for ($i = 1; $i <= $adjustmentCount; $i++) {
                $adjustment = StockAdjustment::create([
                    'tenant_id' => $tenant->id,
                    'outlet_id' => $outlet->id,
                    'adjustment_date' => now(),
                    'reason' => 'Monthly Opname ' . $i,
                    'notes' => 'Seeded Adjustment ' . $i,
                ]);

                $existingStocks = Stock::where('outlet_id', $outlet->id)->get();
                if ($existingStocks->isEmpty()) continue;

                $randomStocks = $existingStocks->random(min($existingStocks->count(), rand(1, 3)));
                foreach ($randomStocks as $stock) {
                    $prevQty = $stock->quantity;
                    $checkedQty = max(0, $prevQty + rand(-5, 5));
                    $variance = $checkedQty - $prevQty;

                    StockAdjustmentLine::create([
                        'stock_adjustment_id' => $adjustment->id,
                        'item_id' => $stock->item_id,
                        'item_variant_id' => $stock->item_variant_id,
                        'prev_quantity' => $prevQty,
                        'checked_quantity' => $checkedQty,
                        'variance' => $variance,
                    ]);

                    $stock->quantity = $checkedQty;
                    $stock->save();

                    if ($variance != 0) {
                        StockHistory::create([
                            'tenant_id' => $tenant->id,
                            'outlet_id' => $outlet->id,
                            'item_id' => $stock->item_id,
                            'item_variant_id' => $stock->item_variant_id,
                            'quantity_change' => $variance,
                            'reference_type' => 'adjustment',
                            'reference_id' => $adjustment->id,
                            'date' => $adjustment->adjustment_date,
                        ]);
                    }
                }
        }
    }
}
}
