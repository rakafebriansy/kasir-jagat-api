<?php

namespace App\Modules\Sales\database\seeders;

use App\Modules\Core\Models\Tenant;
use App\Modules\Sales\Models\Pricelist;
use App\Modules\Sales\Models\PricelistItem;
use App\Modules\MasterData\Models\ItemVariant;
use Illuminate\Database\Seeder;

class PricelistSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
        if (!$tenant) return;

        $pricelist = Pricelist::updateOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'Reseller VIP'],
            ['is_active' => true]
        );

        $variants = ItemVariant::whereHas('item', function($q) use ($tenant) {
            $q->where('tenant_id', $tenant->id);
        })->take(2)->get();

        foreach ($variants as $variant) {
            PricelistItem::updateOrCreate(
                [
                    'pricelist_id' => $pricelist->id,
                    'item_id' => $variant->item_id,
                    'item_variant_id' => $variant->id,
                ],
                ['price' => $variant->selling_price * 0.9] // 10% discount for VIP
            );
        }
    }
}
