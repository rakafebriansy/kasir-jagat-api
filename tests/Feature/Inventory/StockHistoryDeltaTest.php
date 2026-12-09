<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\Inventory\Models\StockHistory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StockHistoryDeltaTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Outlet $outlet;

    private Carbon $started;

    protected function setUp(): void
    {
        parent::setUp();
        $this->started = Carbon::parse('2026-12-09 12:00:00', config('app.timezone'));
        $this->travelTo($this->started);
        $this->tenant = Tenant::create(['name' => 'Delta tenant', 'is_active' => true]);
        $this->outlet = Outlet::create(['tenant_id' => $this->tenant->id, 'name' => 'Delta outlet']);
        Sanctum::actingAs(User::factory()->create(['tenant_id' => $this->tenant->id, 'role' => 'tenant']));
    }

    private function movement(string $item, int $age = 0, ?string $date = null, ?Outlet $outlet = null, ?string $id = null): StockHistory
    {
        $outlet ??= $this->outlet;
        $history = new StockHistory;
        $history->forceFill([
            'id' => $id ?? (string) Str::uuid(),
            'tenant_id' => $outlet->tenant_id,
            'outlet_id' => $outlet->id,
            'item_id' => $item,
            'item_name' => 'Fixture item',
            'quantity_change' => 2,
            'cost_price' => 1000,
            'reference_type' => 'inbound',
            'reference_id' => (string) Str::uuid(),
            'date' => $date ?? $this->started->toDateTimeString(),
            'created_at' => $this->started->copy()->subSeconds($age),
            'updated_at' => $this->started,
        ])->save();

        return $history;
    }

    private function endpoint(array $query = []): string
    {
        return '/api/inventory/stocks/bulk-history?'.http_build_query(array_merge(['outlet_id' => $this->outlet->id], $query));
    }

    public function test_full_response_preserves_data_shape_and_adds_server_cursor(): void
    {
        $item = (string) Str::uuid();
        $history = $this->movement($item, 3600);
        $this->assertDatabaseHas('stock_histories', ['id' => $history->id, 'item_id' => $item]);
        $response = $this->getJson($this->endpoint())->assertOk();
        $this->assertNotEmpty($response->json('data'), json_encode($response->json()));
        $response
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.mode', 'full')
            ->assertJsonPath('meta.next_since', $this->started->timestamp - 300)
            ->assertJsonPath("data.$item.0.id", $history->id)
            ->assertJsonPath("data.$item.0.outlet_name", 'Delta outlet');
        $this->assertSame([
            'id', 'item_id', 'date', 'quantity_change', 'reference_type', 'reference_id',
            'cost_price', 'outlet_name', 'supplier_name', 'adjustment_reason', 'adjustment_notes',
        ], array_keys($response->json("data.$item.0")));
    }

    public function test_delta_filters_creation_time_inclusively_even_when_business_date_is_backdated(): void
    {
        $item = (string) Str::uuid();
        $oldItem = (string) Str::uuid();
        $this->movement($oldItem, 301);
        $this->movement($item, 301);
        $boundary = $this->movement($item, 300);
        $backdated = $this->movement($item, 1, '2026-11-09 00:00:00');
        $response = $this->getJson($this->endpoint(['since' => $this->started->timestamp - 300]))
            ->assertOk()->assertJsonPath('meta.mode', 'delta');
        $this->assertArrayNotHasKey($oldItem, $response->json('data'));
        $this->assertSame([$boundary->id, $backdated->id], array_column($response->json("data.$item"), 'id'));
    }

    public function test_limit_and_uuid_tie_break_are_deterministic_in_full_and_delta(): void
    {
        $item = (string) Str::uuid();
        $ids = [];
        for ($index = 1; $index <= 15; $index++) {
            $id = sprintf('00000000-0000-4000-8000-%012d', $index);
            $ids[] = $id;
            $this->movement($item, 1, null, null, $id);
        }
        $expected = array_slice(array_reverse($ids), 0, 10);
        foreach ([[], ['since' => $this->started->timestamp - 300]] as $query) {
            $response = $this->getJson($this->endpoint($query))->assertOk();
            $this->assertSame($expected, array_column($response->json("data.$item"), 'id'));
        }
        $response = $this->getJson($this->endpoint(['limit_per_item' => 2]))->assertOk();
        $this->assertSame(array_slice($expected, 0, 2), array_column($response->json("data.$item"), 'id'));
    }

    public function test_overlap_includes_history_that_becomes_visible_after_previous_request(): void
    {
        $cursor = $this->getJson($this->endpoint())->assertOk()->json('meta.next_since');
        $item = (string) Str::uuid();
        $late = $this->movement($item, 200);
        $this->travelTo($this->started->copy()->addSeconds(20));
        $this->getJson($this->endpoint(['since' => $cursor]))->assertOk()
            ->assertJsonPath('meta.mode', 'delta')
            ->assertJsonPath("data.$item.0.id", $late->id);
    }

    #[DataProvider('invalidCursors')]
    public function test_invalid_cursor_falls_back_to_full_without_a_client_error(mixed $cursor): void
    {
        $item = (string) Str::uuid();
        $history = $this->movement($item, 7200);
        $this->getJson($this->endpoint(['since' => $cursor]))->assertOk()
            ->assertJsonPath('meta.mode', 'full')
            ->assertJsonPath("data.$item.0.id", $history->id);
    }

    public static function invalidCursors(): array
    {
        return [
            'empty' => [''], 'letters' => ['abc'], 'negative' => ['-5'],
            'decimal' => ['1.5'], 'too long' => ['12345678901'], 'array' => [['1']],
            'nested' => [['since' => ['1']]], 'embedded whitespace' => ['12 3'],
            'injection' => ["0' OR 1=1"], 'scientific' => ['1e9'],
            'unicode' => ['１２３'], 'null' => [null],
        ];
    }

    public function test_epoch_zero_is_valid_and_future_cursor_returns_empty_delta(): void
    {
        $item = (string) Str::uuid();
        $history = $this->movement($item);
        $this->getJson($this->endpoint(['since' => '0']))->assertOk()
            ->assertJsonPath('meta.mode', 'delta')->assertJsonPath("data.$item.0.id", $history->id);
        $this->getJson($this->endpoint(['since' => '9999999999']))->assertOk()
            ->assertJsonPath('meta.mode', 'delta')->assertJsonPath('data', [])
            ->assertJsonPath('meta.next_since', $this->started->timestamp - 300);
    }

    public function test_delta_is_isolated_by_tenant_and_outlet(): void
    {
        $item = (string) Str::uuid();
        $own = $this->movement($item);
        $otherOutlet = Outlet::create(['tenant_id' => $this->tenant->id, 'name' => 'Other outlet']);
        $this->movement($item, 0, null, $otherOutlet);
        $tenant = Tenant::create(['name' => 'Other tenant', 'is_active' => true]);
        $foreignOutlet = Outlet::create(['tenant_id' => $tenant->id, 'name' => 'Foreign outlet']);
        $this->movement($item, 0, null, $foreignOutlet);
        $response = $this->getJson($this->endpoint(['since' => $this->started->timestamp - 300]))->assertOk();
        $this->assertSame([$own->id], array_column($response->json("data.$item"), 'id'));
        $this->getJson($this->endpoint(['outlet_id' => $foreignOutlet->id, 'since' => '0']))
            ->assertOk()->assertJsonPath('data', []);
    }

    public function test_cursor_is_captured_before_history_query(): void
    {
        DB::listen(function ($query) {
            if (str_contains($query->sql, 'stock_histories')) {
                Carbon::setTestNow($this->started->copy()->addMinutes(2));
            }
        });
        $this->getJson($this->endpoint())->assertOk()
            ->assertJsonPath('meta.next_since', $this->started->timestamp - 300);
    }

    public function test_created_at_index_has_the_expected_column_order(): void
    {
        $index = collect(Schema::getIndexes('stock_histories'))->firstWhere('name', 'idx_history_outlet_created');
        $this->assertNotNull($index);
        $this->assertSame(['tenant_id', 'outlet_id', 'created_at'], $index['columns']);
    }

    public function test_delta_uses_created_at_range_index_without_changing_full_query_index_choice(): void
    {
        DB::enableQueryLog();
        $this->getJson($this->endpoint(['since' => '0']))->assertOk();
        $query = collect(DB::getQueryLog())->first(fn ($entry) => str_contains(strtolower($entry['query']), 'row_number'));
        $this->assertStringContainsString('force index (idx_history_outlet_created)', $query['query']);
        DB::flushQueryLog();
        $this->getJson($this->endpoint())->assertOk();
        $query = collect(DB::getQueryLog())->first(fn ($entry) => str_contains(strtolower($entry['query']), 'row_number'));
        $this->assertStringNotContainsString('force index', $query['query']);
        DB::disableQueryLog();
    }

    public function test_delta_falls_back_without_index_hint_when_index_is_missing(): void
    {
        $item = (string) Str::uuid();
        $recent = $this->movement($item, 60);
        $this->movement($item, 7200);
        Log::spy();
        $hintedAttempts = 0;
        DB::connection()->beforeExecuting(function (string $sql) use (&$hintedAttempts) {
            if (str_contains($sql, 'force index')) {
                $hintedAttempts++;
                $previous = new PDOException("SQLSTATE[42000]: Key 'idx_history_outlet_created' doesn't exist");
                $previous->errorInfo = ['42000', 1176, "Key 'idx_history_outlet_created' doesn't exist"];
                throw new QueryException('mysql', $sql, [], $previous);
            }
        });

        $since = (string) ($this->started->timestamp - 300);
        $this->getJson($this->endpoint(['since' => $since]))->assertOk()
            ->assertJsonPath('meta.mode', 'delta')
            ->assertJsonCount(1, "data.$item")
            ->assertJsonPath("data.$item.0.id", $recent->id);

        $this->assertSame(1, $hintedAttempts);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_delta_does_not_swallow_unrelated_query_errors(): void
    {
        DB::connection()->beforeExecuting(function (string $sql) {
            if (str_contains($sql, 'force index')) {
                $previous = new PDOException('SQLSTATE[HY000]: General error');
                $previous->errorInfo = ['HY000', 2006, 'MySQL server has gone away'];
                throw new QueryException('mysql', $sql, [], $previous);
            }
        });

        $this->withoutExceptionHandling();
        $this->expectException(QueryException::class);
        $this->getJson($this->endpoint(['since' => (string) $this->started->timestamp]));
    }

    public function test_missing_outlet_and_unauthenticated_access_keep_existing_errors(): void
    {
        $this->getJson('/api/inventory/stocks/bulk-history')->assertStatus(400);
        auth()->forgetGuards();
        $this->getJson($this->endpoint())->assertUnauthorized();
    }
}
