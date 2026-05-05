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
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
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
            ['cat' => $catBasicGoods, 'name' => 'Beras Rojo Lele 5Kg', 'sku' => 'BRL-5KG', 'uom' => $uomPcs, 'price' => 65000],
            ['cat' => $catBasicGoods, 'name' => 'Beras Rojo Lele 25Kg', 'sku' => 'BRL-25KG', 'uom' => $uomPcs, 'price' => 315000],
            ['cat' => $catBasicGoods, 'name' => 'Minyak Goreng Bimoli 2L', 'sku' => 'BIM-2L-DUS', 'uom' => $uomDus, 'price' => 205000, 'variant' => 'Dus isi 6'],
            ['cat' => $catBasicGoods, 'name' => 'Minyak Goreng Bimoli 2L', 'sku' => 'BIM-2L-PCS', 'uom' => $uomPcs, 'price' => 35000, 'variant' => 'Pcs'],
            ['cat' => $catBasicGoods, 'name' => 'Gula Pasir Gulaku 1Kg', 'sku' => 'GLK-1KG-DUS', 'uom' => $uomDus, 'price' => 380000, 'variant' => 'Dus isi 24'],
            ['cat' => $catBasicGoods, 'name' => 'Tepung Terigu Segitiga Biru 1Kg', 'sku' => 'SGB-1KG', 'uom' => $uomDus, 'price' => 140000, 'variant' => 'Dus isi 12'],

            ['cat' => $catDrink, 'name' => 'Kopi Kapal Api Mix', 'sku' => 'KAP-MIX-DUS', 'uom' => $uomDus, 'price' => 135000, 'variant' => 'Dus isi 12 Renteng'],
            ['cat' => $catDrink, 'name' => 'Kopi Kapal Api Mix', 'sku' => 'KAP-MIX-RTG', 'uom' => $uomRenteng, 'price' => 12000, 'variant' => '1 Renteng isi 10'],
            ['cat' => $catDrink, 'name' => 'Aqua Botol 600ml', 'sku' => 'AQUA-600-DUS', 'uom' => $uomDus, 'price' => 52000, 'variant' => 'Dus isi 24'],
            ['cat' => $catDrink, 'name' => 'Aqua Gelas 240ml', 'sku' => 'AQUA-240-DUS', 'uom' => $uomDus, 'price' => 32000, 'variant' => 'Dus isi 48'],
            ['cat' => $catDrink, 'name' => 'Teh Gelas', 'sku' => 'TEH-GLS-DUS', 'uom' => $uomDus, 'price' => 21000, 'variant' => 'Dus isi 24'],
            ['cat' => $catDrink, 'name' => 'Susu Indomilk Kental Manis', 'sku' => 'IND-SKM-KLG', 'uom' => $uomLusin, 'price' => 145000, 'variant' => 'Lusin'],

            ['cat' => $catSnack, 'name' => 'Indomie Rasa Kaldu Ayam', 'sku' => 'IND-KLD-DUS', 'uom' => $uomDus, 'price' => 110000, 'variant' => 'Dus isi 40'],
            ['cat' => $catSnack, 'name' => 'Indomie Mie Goreng', 'sku' => 'IND-GRG-DUS', 'uom' => $uomDus, 'price' => 115000, 'variant' => 'Dus isi 40'],
            ['cat' => $catSnack, 'name' => 'Taro Net Seaweed', 'sku' => 'TRO-SWD-PACK', 'uom' => $uomPack, 'price' => 45000, 'variant' => 'Pack isi 10'],
            ['cat' => $catSnack, 'name' => 'Chitato Rasa Sapi Panggang', 'sku' => 'CHT-SP-PACK', 'uom' => $uomPack, 'price' => 55000, 'variant' => 'Pack isi 10'],
            ['cat' => $catSnack, 'name' => 'Kacang Garuda Rosta', 'sku' => 'GRD-RST-Renteng', 'uom' => $uomRenteng, 'price' => 9500, 'variant' => 'Renteng isi 10'],

            ['cat' => $catPersonalCare, 'name' => 'Sabun Mandi Lifebuoy Merah', 'sku' => 'LFB-MRH-DUS', 'uom' => $uomDus, 'price' => 285000, 'variant' => 'Dus isi 144'],
            ['cat' => $catPersonalCare, 'name' => 'Sabun Mandi Lifebuoy Merah', 'sku' => 'LFB-MRH-LSN', 'uom' => $uomLusin, 'price' => 25000, 'variant' => 'Lusin'],
            ['cat' => $catPersonalCare, 'name' => 'Shampoo Clear Menthol 170ml', 'sku' => 'CLR-MEN-170', 'uom' => $uomLusin, 'price' => 240000, 'variant' => 'Lusin isi 12'],
            ['cat' => $catPersonalCare, 'name' => 'Pasta Gigi Pepsodent 190g', 'sku' => 'PEP-190-DUS', 'uom' => $uomDus, 'price' => 480000, 'variant' => 'Dus isi 48'],
            ['cat' => $catPersonalCare, 'name' => 'Sikat Gigi Formula', 'sku' => 'FRM-SKT-LSN', 'uom' => $uomLusin, 'price' => 45000, 'variant' => 'Lusin'],
            ['cat' => $catPersonalCare, 'name' => 'Detergen Rinso Anti Noda 700g', 'sku' => 'RNS-700-BAL', 'uom' => $uomBal, 'price' => 210000, 'variant' => 'Bal isi 12'],
            
            // Multi-variant items
            [
                'cat' => $catDrink, 
                'name' => 'Susu Indomilk 190ml', 
                'sku' => 'IND-190', 
                'uom' => $uomPcs, 
                'price' => 5000, 
                'variants' => [
                    ['name' => 'Coklat', 'sku' => 'IND-190-CKT', 'price' => 5200],
                    ['name' => 'Vanilla', 'sku' => 'IND-190-VNL', 'price' => 5000],
                    ['name' => 'Strawberry', 'sku' => 'IND-190-STB', 'price' => 5000],
                ]
            ],
            [
                'cat' => $catBasicGoods, 
                'name' => 'Beras Rojo Lele', 
                'sku' => 'BRL', 
                'uom' => $uomPcs, 
                'price' => 13000, 
                'variants' => [
                    ['name' => '5Kg', 'sku' => 'BRL-5KG-VAR', 'price' => 65000],
                    ['name' => '10Kg', 'sku' => 'BRL-10KG-VAR', 'price' => 128000],
                    ['name' => '25Kg', 'sku' => 'BRL-25KG-VAR', 'price' => 310000],
                ]
            ],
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
                    'description' => 'Produk grosir ' . $data['name'],
                    'attributes' => [],
                    'is_active' => true
                ]
            );

            if (isset($data['variants']) && is_array($data['variants'])) {
                foreach ($data['variants'] as $vData) {
                    ItemVariant::updateOrCreate(
                        ['sku' => $vData['sku']],
                        [
                            'item_id' => $item->id,
                            'uom_id' => $data['uom']->id ?? ($uomPcs->id ?? null),
                            'name' => $vData['name'],
                            'cost_price' => $vData['price'] * 0.8,
                            'selling_price' => $vData['price'],
                            'attributes' => [],
                            'is_active' => true
                        ]
                    );
                }
            } else {
                ItemVariant::updateOrCreate(
                    ['sku' => $data['sku']],
                    [
                        'item_id' => $item->id,
                        'uom_id' => $data['uom']->id ?? ($uomPcs->id ?? null),
                        'name' => $data['variant'] ?? 'Default',
                        'cost_price' => $data['price'] * 0.8,
                        'selling_price' => $data['price'],
                        'attributes' => [],
                        'is_active' => true
                    ]
                );
            }
        }
    }
}
