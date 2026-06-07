<?php

namespace App\Modules\MasterData\database\seeders;

use App\Modules\Core\Models\Tenant;
use App\Modules\MasterData\Models\Category;
use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use App\Modules\MasterData\Models\Uom;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::first();
        if (!$tenant)
            return;

        $uomPcs = Uom::where('name', 'Pcs')->first();
        $uomDus = Uom::where('tenant_id', $tenant->id)->where('name', 'Dus')->first();
        $uomRenteng = Uom::where('tenant_id', $tenant->id)->where('name', 'Renteng')->first();
        $uomLusin = Uom::where('tenant_id', $tenant->id)->where('name', 'Lusin')->first();
        $uomPack = Uom::where('tenant_id', $tenant->id)->where('name', 'Pack')->first();
        $uomBal = Uom::where('tenant_id', $tenant->id)->where('name', 'Bal')->first();

        $catBasicGoods = Category::where('tenant_id', $tenant->id)->where('slug', 'sembako')->first();
        $catDrink = Category::where('tenant_id', $tenant->id)->where('slug', 'minuman')->first();
        $catSnack = Category::where('tenant_id', $tenant->id)->where('slug', 'snack')->first();
        $catPersonalCare = Category::where('tenant_id', $tenant->id)->where('slug', 'perawatan-tubuh')->first();

        $itemsData = [
            [
                'cat' => $catBasicGoods, 'name' => 'Beras Rojo Lele 5Kg', 'sku' => 'BRL-5KG', 'uom' => $uomPcs, 'price' => 65000,
                'variants' => [
                    ['name' => 'Eceran', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 65000]]],
                    ['name' => 'Grosir', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 64000], ['tier_qty' => 5, 'tier_price' => 63000]]],
                ]
            ],
            [
                'cat' => $catBasicGoods, 'name' => 'Minyak Goreng Bimoli 2L', 'sku' => 'BIM-2L', 'uom' => $uomPcs, 'price' => 35000,
                'variants' => [
                    ['name' => 'Eceran', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 35000]]],
                    ['name' => 'Grosir', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 34500], ['tier_qty' => 6, 'tier_price' => 34000], ['tier_qty' => 12, 'tier_price' => 33500]]],
                    ['name' => 'Promo Idul Fitri', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 32000]]],
                ]
            ],
            [
                'cat' => $catBasicGoods, 'name' => 'Gula Pasir Gulaku 1Kg', 'sku' => 'GLK-1KG', 'uom' => $uomPcs, 'price' => 16000,
                'variants' => [
                    ['name' => 'Eceran', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 16000]]],
                    ['name' => 'Grosir', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 15500], ['tier_qty' => 24, 'tier_price' => 15000]]],
                ]
            ],
            [
                'cat' => $catDrink, 'name' => 'Kopi Kapal Api Mix', 'sku' => 'KAP-MIX', 'uom' => $uomRenteng, 'price' => 12000,
                'variants' => [
                    ['name' => 'Eceran', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 12000]]],
                    ['name' => 'Grosir', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 11500], ['tier_qty' => 10, 'tier_price' => 11000]]],
                ]
            ],
            [
                'cat' => $catDrink, 'name' => 'Aqua Botol 600ml', 'sku' => 'AQUA-600', 'uom' => $uomPcs, 'price' => 3000,
                'variants' => [
                    ['name' => 'Eceran', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 3000]]],
                    ['name' => 'Grosir', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 2800], ['tier_qty' => 24, 'tier_price' => 2500]]],
                ]
            ],
            [
                'cat' => $catSnack, 'name' => 'Indomie Mie Goreng', 'sku' => 'IND-GRG', 'uom' => $uomPcs, 'price' => 3000,
                'variants' => [
                    ['name' => 'Eceran', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 3000]]],
                    ['name' => 'Grosir', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 2900], ['tier_qty' => 40, 'tier_price' => 2800]]],
                ]
            ],
            [
                'cat' => $catSnack, 'name' => 'Taro Net Seaweed', 'sku' => 'TRO-SWD', 'uom' => $uomPcs, 'price' => 5000,
                'variants' => [
                    ['name' => 'Eceran', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 5000]]],
                    ['name' => 'Grosir', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 4800], ['tier_qty' => 10, 'tier_price' => 4500]]],
                ]
            ],
            [
                'cat' => $catPersonalCare, 'name' => 'Sabun Mandi Lifebuoy Merah', 'sku' => 'LFB-MRH', 'uom' => $uomPcs, 'price' => 4000,
                'variants' => [
                    ['name' => 'Eceran', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 4000]]],
                    ['name' => 'Grosir', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 3800], ['tier_qty' => 12, 'tier_price' => 3500]]],
                ]
            ],
            [
                'cat' => $catDrink, 'name' => 'Susu Indomilk 190ml', 'sku' => 'IND-190', 'uom' => $uomPcs, 'price' => 5000,
                'variants' => [
                    ['name' => 'Eceran', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 5000]]],
                    ['name' => 'Grosir', 'price_tiers' => [['tier_qty' => 1, 'tier_price' => 4800], ['tier_qty' => 24, 'tier_price' => 4500]]],
                ]
            ]
        ];

        foreach ($itemsData as $data) {
            $item = Item::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => $data['name']],
                [
                    'category_id' => $data['cat']->id ?? null,
                    'uom_id' => $data['uom']->id ?? ($uomPcs->id ?? null),
                    'sku' => $data['sku'],
                    'cost_price' => $data['price'] * 0.8,
                    'selling_price' => $data['price'],
                    'description' => 'Produk ' . $data['name'],
                    'attributes' => [],
                    'is_active' => true
                ]
            );

            if (isset($data['variants']) && is_array($data['variants'])) {
                foreach ($data['variants'] as $vData) {
                    ItemVariant::updateOrCreate(
                        ['item_id' => $item->id, 'name' => $vData['name']],
                        [
                            'price_tiers' => $vData['price_tiers'],
                            'is_active' => true
                        ]
                    );
                }
            } else {
                ItemVariant::updateOrCreate(
                    ['item_id' => $item->id, 'name' => 'Eceran'],
                    [
                        'price_tiers' => [['tier_qty' => 1, 'tier_price' => $data['price']]],
                        'is_active' => true
                    ]
                );
            }
        }
    }
}
