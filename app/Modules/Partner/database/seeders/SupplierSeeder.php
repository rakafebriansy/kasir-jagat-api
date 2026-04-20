<?php

namespace App\Modules\Partner\database\Seeders;

use App\Modules\Core\Models\Tenant;
use App\Modules\Partner\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
        if (!$tenant) return;

        $suppliers = [
            [
                'tenant_id' => $tenant->id,
                'name' => 'PT Indofood Sukses Makmur',
                'phone' => '021-1234567',
                'email' => 'sales@indofood.com',
                'address' => 'Sudirman Plaza, Jakarta',
                'contact_person' => 'Anton (Sales)',
            ],
            [
                'tenant_id' => $tenant->id,
                'name' => 'PT Wings Surya',
                'phone' => '031-7654321',
                'email' => 'info@wings.co.id',
                'address' => 'Jl. Tipar Cakung, Surabaya',
                'contact_person' => 'Budi (Distribution)',
            ],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Unilever Indonesia',
                'phone' => '021-889900',
                'email' => 'cs@unilever.com',
                'address' => 'BSD City, Tangerang',
                'contact_person' => 'Santi',
            ],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Gudang Garam',
                'phone' => '0354-12345',
                'email' => 'gg@example.com',
                'address' => 'Kediri, Jawa Timur',
                'contact_person' => 'Edi',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }
}
