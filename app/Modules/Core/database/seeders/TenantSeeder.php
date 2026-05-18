<?php

namespace App\Modules\Core\database\seeders;

use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Seeder;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::updateOrCreate(
            ['name' => 'Tunas Baru'],
            ['is_active' => true]
        );
    }
}
