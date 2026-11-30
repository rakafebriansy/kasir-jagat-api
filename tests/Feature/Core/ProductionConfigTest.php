<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class ProductionConfigTest extends TestCase
{
    use RefreshDatabase;

    protected $originalDefaultDb;

    protected $originalTimezone;

    protected $originalDebug;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalDefaultDb = config('database.default');
        $this->originalTimezone = config('app.timezone');
        $this->originalDebug = config('app.debug');
    }

    protected function tearDown(): void
    {
        config([
            'database.default' => $this->originalDefaultDb,
            'app.timezone' => $this->originalTimezone,
            'app.debug' => $this->originalDebug,
        ]);
        parent::tearDown();
    }

    public function test_timezone_guard_throws_exception_when_app_timezone_offset_mismatches_database(): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.timezone' => '+07:00',
            'app.timezone' => 'UTC',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_TIMEZONE offset');

        $provider = new AppServiceProvider($this->app);
        $provider->boot();
    }

    public function test_timezone_guard_passes_when_app_timezone_matches_database_offset(): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.timezone' => '+07:00',
            'app.timezone' => 'Asia/Jakarta',
        ]);

        $provider = new AppServiceProvider($this->app);
        $provider->boot();

        $this->assertTrue(true);
    }

    public function test_timezone_guard_skips_when_database_connection_has_no_configured_timezone(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.timezone' => null,
            'app.timezone' => 'UTC',
        ]);

        $provider = new AppServiceProvider($this->app);
        $provider->boot();

        $this->assertTrue(true);
    }

    public function test_json_error_response_does_not_leak_stack_trace_when_debug_is_false(): void
    {
        config(['app.debug' => false]);

        Route::get('/api/test-unhandled-server-error', function () {
            throw new RuntimeException('Database password leaked in internal error');
        });

        $response = $this->getJson('/api/test-unhandled-server-error');

        $response->assertStatus(500);
        $response->assertJsonMissing(['trace', 'file', 'line']);
        $response->assertDontSee('Database password leaked');
    }

    public function test_stock_controller_does_not_write_stock_fetch_complete_info_log(): void
    {
        Log::spy();

        $tenant = Tenant::create(['name' => 'Log Test Tenant', 'is_active' => true]);
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Log Test User',
            'email' => 'logtest@example.com',
            'password' => bcrypt('password'),
            'role' => 'tenant',
        ]);
        Outlet::create([
            'tenant_id' => $tenant->id,
            'name' => 'Main Outlet',
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/inventory/stocks');
        $response->assertStatus(200);

        Log::shouldNotHaveReceived('info', function ($message) {
            return is_string($message) && str_contains($message, 'Stock Fetch complete');
        });
    }

    public function test_timezone_guard_throws_exception_when_app_timezone_is_empty(): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.timezone' => '+07:00',
            'app.timezone' => '',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_TIMEZONE is not configured.');

        $provider = new AppServiceProvider($this->app);
        $provider->boot();
    }

    public function test_timezone_guard_throws_exception_for_makassar_timezone_mismatch(): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.timezone' => '+07:00',
            'app.timezone' => 'Asia/Makassar',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_TIMEZONE offset');

        $provider = new AppServiceProvider($this->app);
        $provider->boot();
    }

    public function test_json_404_response_does_not_leak_stack_trace_when_debug_is_false(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/api/nonexistent-route-'.uniqid());

        $response->assertStatus(404);
        $response->assertJsonMissing(['trace', 'file', 'line']);
    }

    public function test_validation_422_response_still_retains_errors_payload_when_debug_is_false(): void
    {
        config(['app.debug' => false]);

        $response = $this->postJson('/api/core/auth/login', []);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors']);
        $response->assertJsonMissing(['trace', 'file', 'line']);
    }
}
