<?php

namespace App\Modules\Partner\database\seeders;

use App\Modules\Core\Models\Tenant;
use App\Modules\Partner\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenant = Tenant::where('name', 'PT Grosir Nusantara')->first();
        if (!$tenant) return;

        $customers = [
            [
                'tenant_id' => $tenant->id,
                'name' => 'Toko Berkah Abadi',
                'phone' => '08123456789',
                'email' => 'berkah@example.com',
                'address' => 'Jl. Raya No. 1, Jakarta',
            ],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Warung Pojok',
                'phone' => '08223344556',
                'email' => 'pojok@example.com',
                'address' => 'Jl. Mawar No. 12, Bandung',
            ],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Minimarket Sejahtera',
                'phone' => '08334455667',
                'email' => 'sejahtera@example.com',
                'address' => 'Jl. Melati No. 5, Surabaya',
            ],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Bpk. Budi (Personal)',
                'phone' => '08556677889',
                'email' => 'budi@example.com',
                'address' => 'Perum Indah Blok A, Tangerang',
            ],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Ibu Siti',
                'phone' => '08778899001',
                'email' => 'siti@example.com',
                'address' => 'Jl. Anggrek No. 8, Semarang',
            ],
        ];

        $pricelist = \App\Modules\Sales\Models\Pricelist::where('tenant_id', $tenant->id)->first();

        foreach ($customers as $index => $customerData) {
            $customer = Customer::create($customerData);
            
            // Assign pricelist to every other customer
            if ($pricelist && $index % 2 == 0) {
                $customer->update(['pricelist_id' => $pricelist->id]);
            }
        }
    }
}
