<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('name', 'Tunas Baru')->first();
        if (!$tenant) return;

        $outlet1 = Outlet::where('tenant_id', $tenant->id)->where('name', 'Tunas Baru')->first();
        // $outlet2 = Outlet::where('tenant_id', $tenant->id)->where('name', 'Cabang Sidoarjo')->first();

        User::updateOrCreate(
            ['email' => 'kerenr445@gmail.com'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Raka Febrian',
                'username' => 'admin',
                'password' => Hash::make('password123'),
                'role' => 'tenant'
            ]
        );

        $cashier1 = User::updateOrCreate(
            ['email' => 'siti@grosir.com'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Siti Kasir 1',
                'username' => 'siti',
                'password' => Hash::make('password123'),
                'role' => 'employee'
            ]
        );
        if ($outlet1) $cashier1->accessibleOutlets()->sync([$outlet1->id]);

        // $cashier2 = User::updateOrCreate(
        //     ['email' => 'agus@grosir.com'],
        //     [
        //         'tenant_id' => $tenant->id,
        //         'name' => 'Agus Kasir 2',
        //         'username' => 'agus',
        //         'password' => Hash::make('password123'),
        //         'role' => 'employee'
        //     ]
        // );
        // if ($outlet2) $cashier2->accessibleOutlets()->sync([$outlet2->id]);
    }
}
