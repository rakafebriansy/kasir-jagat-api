<?php

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\Inventory\Http\Controllers\StockController;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || DB::getDatabaseName() !== 'history_delta_test' || DB::getDriverName() !== 'mysql') {
    throw new RuntimeException('Benchmark requires MySQL database history_delta_test and APP_ENV=testing.');
}
if (DB::table('stock_histories')->count() !== 0) {
    throw new RuntimeException('Benchmark requires empty stock_histories; existing data must not be changed.');
}

const HISTORY_BENCHMARK_ROWS = 100000;
const HISTORY_BENCHMARK_ITEMS = 300;
const HISTORY_BENCHMARK_BATCH = 1000;
const HISTORY_BENCHMARK_REPEATS = 3;

$migrationPath = 'app/Modules/Inventory/database/migrations/2026_12_09_000002_add_created_at_index_to_stock_histories_table.php';
$foreignKeys = Schema::getForeignKeys('stock_histories');
$originalIndexes = Schema::getIndexes('stock_histories');
if (! collect($originalIndexes)->contains('name', 'idx_history_outlet_created')) {
    throw new RuntimeException('Run migrations before benchmark to test the indexed -> rollback -> indexed lifecycle.');
}
if (Artisan::call('migrate:rollback', ['--path' => $migrationPath, '--step' => 1, '--force' => true]) !== 0) {
    throw new RuntimeException(Artisan::output());
}
if (Schema::getForeignKeys('stock_histories') !== $foreignKeys || collect(Schema::getIndexes('stock_histories'))->contains('name', 'idx_history_outlet_created')) {
    throw new RuntimeException('Rollback changed foreign keys or left the delta index behind.');
}
echo 'ROLLBACK PASS foreign_keys='.count($foreignKeys).PHP_EOL;

$started = Carbon::parse('2026-12-09 12:00:00', config('app.timezone'));
Carbon::setTestNow($started);
try {
    foreach (['before', 'after'] as $phase) {
        if ($phase === 'after') {
            if (Artisan::call('migrate', ['--path' => $migrationPath, '--force' => true]) !== 0) {
                throw new RuntimeException(Artisan::output());
            }
            if (Schema::getForeignKeys('stock_histories') !== $foreignKeys || Schema::getIndexes('stock_histories') !== $originalIndexes) {
                throw new RuntimeException('Reapply did not restore indexes and foreign keys exactly.');
            }
            echo 'REAPPLY PASS indexes='.count($originalIndexes).' foreign_keys='.count($foreignKeys).PHP_EOL;
        }
        DB::beginTransaction();
        try {
            $tenant = Tenant::create(['name' => 'Synthetic benchmark tenant', 'is_active' => true]);
            $outlet = Outlet::create(['tenant_id' => $tenant->id, 'name' => 'Synthetic benchmark outlet']);
            Auth::setUser(User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'tenant']));
            $batch = [];
            for ($index = 0; $index < HISTORY_BENCHMARK_ROWS; $index++) {
                $created = $started->copy()->subMinutes($index)->toDateTimeString();
                $batch[] = [
                    'id' => sprintf('00000000-0000-4000-8000-%012d', $index),
                    'tenant_id' => $tenant->id, 'outlet_id' => $outlet->id,
                    'item_id' => sprintf('10000000-0000-4000-8000-%012d', $index % HISTORY_BENCHMARK_ITEMS),
                    'item_name' => 'Synthetic item', 'quantity_change' => 1, 'cost_price' => 1000,
                    'reference_type' => 'sale', 'reference_id' => '20000000-0000-4000-8000-000000000000',
                    'date' => $created, 'created_at' => $created, 'updated_at' => $created,
                ];
                if (count($batch) === HISTORY_BENCHMARK_BATCH) {
                    DB::table('stock_histories')->insert($batch);
                    $batch = [];
                }
            }
            $modes = $phase === 'before'
                ? ['full' => null]
                : ['full' => null, 'delta_5m' => $started->timestamp - 300, 'delta_7d' => $started->copy()->subDays(7)->timestamp];
            foreach ($modes as $mode => $since) {
                $parameters = ['outlet_id' => $outlet->id, 'limit_per_item' => '10'];
                if ($since !== null) {
                    $parameters['since'] = (string) $since;
                }
                $times = [];
                for ($repeat = 0; $repeat < HISTORY_BENCHMARK_REPEATS; $repeat++) {
                    DB::flushQueryLog();
                    DB::enableQueryLog();
                    $clock = hrtime(true);
                    $response = app(StockController::class)->bulkHistory(Request::create('/api/inventory/stocks/bulk-history', 'GET', $parameters));
                    $times[] = (hrtime(true) - $clock) / 1000000;
                    $query = collect(DB::getQueryLog())->first(fn ($entry) => str_contains(strtolower($entry['query']), 'row_number'));
                    DB::disableQueryLog();
                }
                sort($times);
                $explain = DB::select('EXPLAIN ANALYZE '.$query['query'], $query['bindings']);
                $payload = $response->getData(true);
                $rows = array_sum(array_map('count', $payload['data']));
                echo json_encode(['phase' => $phase, 'mode' => $mode, 'median_ms' => $times[1], 'returned_rows' => $rows, 'payload_bytes' => strlen($response->getContent()), 'explain' => $explain], JSON_UNESCAPED_SLASHES).PHP_EOL;
            }
        } finally {
            DB::rollBack();
        }
    }
} finally {
    Carbon::setTestNow();
}
echo 'CLEANUP PASS histories='.DB::table('stock_histories')->count().PHP_EOL;
