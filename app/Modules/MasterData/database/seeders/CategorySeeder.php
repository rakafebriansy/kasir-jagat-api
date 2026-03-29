<?php

namespace App\Modules\MasterData\database\seeders;

use App\Modules\Core\Models\Tenant;
use App\Modules\MasterData\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
        if (!$tenant) return;

        Category::updateOrCreate(['tenant_id' => $tenant->id, 'name' => 'Sembako'], ['slug' => 'sembako']);
        Category::updateOrCreate(['tenant_id' => $tenant->id, 'name' => 'Minuman'], ['slug' => 'minuman']);
        Category::updateOrCreate(['tenant_id' => $tenant->id, 'name' => 'Snack & Makanan Ringan'], ['slug' => 'snack']);
        Category::updateOrCreate(['tenant_id' => $tenant->id, 'name' => 'Perawatan Tubuh'], ['slug' => 'perawatan-tubuh']);
    }
}
