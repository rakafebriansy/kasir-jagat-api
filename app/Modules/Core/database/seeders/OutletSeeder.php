<?php

namespace App\Modules\Core\database\seeders;

use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Seeder;

class OutletSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
        if (!$tenant) return;

        Outlet::updateOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'Gudang Pusat Surabaya'],
            ['address' => 'Jl. Rungkut Industri No. 10']
        );

        Outlet::updateOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'Cabang Sidoarjo'],
            ['address' => 'Jl. Pahlawan Sidoarjo No. 55']
        );
    }
}
