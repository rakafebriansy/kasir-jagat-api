<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Models\Tenant;
use App\Providers\AppServiceProvider;
use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RateLimiterStoreTest extends TestCase
{
    use RefreshDatabase;

    private ?string $tempLimiterDir = null;

    protected function tearDown(): void
    {
        if ($this->tempLimiterDir !== null) {
            File::deleteDirectory($this->tempLimiterDir);
        }

        parent::tearDown();
    }

    public function test_cache_config_defaults_limiter_store_to_file(): void
    {
        $hadEnv = array_key_exists('CACHE_LIMITER_STORE', $_ENV);
        $hadServer = array_key_exists('CACHE_LIMITER_STORE', $_SERVER);
        $prevEnv = $_ENV['CACHE_LIMITER_STORE'] ?? null;
        $prevServer = $_SERVER['CACHE_LIMITER_STORE'] ?? null;
        $prevGetenv = getenv('CACHE_LIMITER_STORE');

        unset($_ENV['CACHE_LIMITER_STORE'], $_SERVER['CACHE_LIMITER_STORE']);
        putenv('CACHE_LIMITER_STORE');

        try {
            $config = require config_path('cache.php');

            $this->assertArrayHasKey('limiter', $config);
            $this->assertSame('file', $config['limiter']);

            $_ENV['CACHE_LIMITER_STORE'] = 'array';
            $_SERVER['CACHE_LIMITER_STORE'] = 'array';
            putenv('CACHE_LIMITER_STORE=array');

            $overrideConfig = require config_path('cache.php');
            $this->assertSame('array', $overrideConfig['limiter']);
        } finally {
            if ($hadEnv) {
                $_ENV['CACHE_LIMITER_STORE'] = $prevEnv;
            }
            if ($hadServer) {
                $_SERVER['CACHE_LIMITER_STORE'] = $prevServer;
            }
            if ($prevGetenv !== false) {
                putenv('CACHE_LIMITER_STORE='.$prevGetenv);
            }
        }
    }

    public function test_api_rate_limiter_uses_file_store_without_writing_to_database_cache_table(): void
    {
        $this->tempLimiterDir = sys_get_temp_dir().'/rate-limiter-test-'.uniqid('', true);
        File::ensureDirectoryExists($this->tempLimiterDir);

        config([
            'cache.default' => 'database',
            'cache.limiter' => 'file',
            'cache.stores.file.path' => $this->tempLimiterDir,
            'cache.stores.file.lock_path' => $this->tempLimiterDir,
            'app.rate_limit' => 2,
        ]);

        Cache::forgetDriver('file');
        \Illuminate\Support\Facades\RateLimiter::clearResolvedInstance(RateLimiter::class);
        app()->forgetInstance(RateLimiter::class);
        app()->getProvider(AppServiceProvider::class)->boot();

        $tenant = Tenant::create(['name' => 'Limiter Store Tenant', 'is_active' => true]);
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Limiter User',
            'email' => 'limiter_user@example.com',
            'password' => bcrypt('password'),
            'role' => 'tenant',
        ]);
        $token = $user->createToken('limiter-token')->plainTextToken;

        for ($i = 0; $i < 2; $i++) {
            $this->withHeader('Authorization', 'Bearer '.$token)
                ->getJson('/api/core/debug-auth')
                ->assertStatus(200);
        }

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/core/debug-auth')
            ->assertStatus(429);

        $this->assertSame(
            0,
            DB::table('cache')->where('key', 'not like', '%sanctum_last_used_%')->count()
        );
        $this->assertSame(
            1,
            DB::table('cache')->where('key', 'like', '%sanctum_last_used_%')->count()
        );
        $this->assertNotEmpty(File::allFiles($this->tempLimiterDir));

        Cache::put('backup_running_status', 'idle', 60);
        $this->assertSame('idle', Cache::get('backup_running_status'));
        $this->assertSame(
            1,
            DB::table('cache')->where('key', 'like', '%backup_running_status%')->count()
        );
    }
}
