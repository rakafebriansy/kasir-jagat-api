<?php

namespace App\Modules\MasterData\database\seeders;

use App\Modules\MasterData\Models\Uom;
use Illuminate\Database\Seeder;

class DefaultUomSeeder extends Seeder
{
    public function run(): void
    {
        Uom::updateOrCreate(
            ['name' => 'Pcs', 'tenant_id' => null],
            ['is_active' => true]
        );
    }
}
