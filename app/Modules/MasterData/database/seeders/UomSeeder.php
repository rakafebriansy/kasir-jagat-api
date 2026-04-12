<?php

namespace App\Modules\MasterData\database\seeders;

use App\Modules\Core\Models\Tenant;
use App\Modules\MasterData\Models\Uom;
use Illuminate\Database\Seeder;

class UomSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
        if (!$tenant) return;

        Uom::updateOrCreate(['name' => 'Pcs', 'tenant_id' => $tenant->id], ['is_active' => true]);
        Uom::updateOrCreate(['tenant_id' => $tenant->id, 'name' => 'Dus']);
        Uom::updateOrCreate(['tenant_id' => $tenant->id, 'name' => 'Renteng']);
        Uom::updateOrCreate(['tenant_id' => $tenant->id, 'name' => 'Lusin']);
        Uom::updateOrCreate(['tenant_id' => $tenant->id, 'name' => 'Pack']);
        Uom::updateOrCreate(['tenant_id' => $tenant->id, 'name' => 'Bal']);
    }
}
