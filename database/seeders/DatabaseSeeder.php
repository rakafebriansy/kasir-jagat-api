<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seeders = [
            \App\Modules\Core\database\seeders\TenantSeeder::class,
            UserSeeder::class,
        ];

        if (env('SEED_DUMMY_DATA', false)) {
            $seeders = array_merge($seeders, [
                \App\Modules\Core\database\seeders\OutletSeeder::class,
                \App\Modules\MasterData\database\seeders\UomSeeder::class,
                \App\Modules\MasterData\database\seeders\CategorySeeder::class,
                \App\Modules\MasterData\database\seeders\ItemSeeder::class,
                \App\Modules\Sales\database\seeders\PricelistSeeder::class,
                \App\Modules\Partner\database\seeders\CustomerSeeder::class,
                \App\Modules\Partner\database\seeders\SupplierSeeder::class,
                \App\Modules\Inventory\database\seeders\InventorySeeder::class,
                \App\Modules\Sales\database\seeders\SalesSeeder::class,
                \App\Modules\Report\database\seeders\ReportSeeder::class,
                \App\Modules\Report\database\seeders\ReportAndHistorySeeder::class,
            ]);
        }

        $this->call($seeders);
    }
}
