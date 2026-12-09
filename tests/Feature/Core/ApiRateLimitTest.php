<?php

namespace Tests\Feature\Core;

use App\Models\User;
use App\Modules\Core\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ApiRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;

    protected $userA;

    protected $userB;

    protected $tokenA;

    protected $tokenB;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('api');

        $this->tenant = Tenant::create(['name' => 'Rate Limit Tenant', 'is_active' => true]);

        $this->userA = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'User A',
            'email' => 'user_a@example.com',
            'password' => bcrypt('password'),
            'role' => 'tenant',
        ]);

        $this->userB = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'User B',
            'email' => 'user_b@example.com',
            'password' => bcrypt('password'),
            'role' => 'tenant',
        ]);

        $this->tokenA = $this->userA->createToken('token-a')->plainTextToken;
        $this->tokenB = $this->userB->createToken('token-b')->plainTextToken;
    }

    public function test_authenticated_api_request_is_rate_limited_per_user(): void
    {
        config(['app.rate_limit' => 3]);

        for ($i = 0; $i < 3; $i++) {
            $response = $this->withHeader('Authorization', 'Bearer '.$this->tokenA)
                ->getJson('/api/core/debug-auth');
            $response->assertStatus(200);
        }

        $response = $this->withHeader('Authorization', 'Bearer '.$this->tokenA)
            ->getJson('/api/core/debug-auth');

        $response->assertStatus(429);
        $response->assertHeader('Retry-After');
    }

    public function test_two_different_users_from_same_ip_do_not_share_rate_limit_quota(): void
    {
        config(['app.rate_limit' => 3]);

        $sharedIp = '10.0.0.99';

        for ($i = 0; $i < 3; $i++) {
            $response = $this->withHeader('Authorization', 'Bearer '.$this->tokenA)
                ->withServerVariables(['REMOTE_ADDR' => $sharedIp])
                ->getJson('/api/core/debug-auth');
            $response->assertStatus(200);
        }

        $responseA = $this->withHeader('Authorization', 'Bearer '.$this->tokenA)
            ->withServerVariables(['REMOTE_ADDR' => $sharedIp])
            ->getJson('/api/core/debug-auth');
        $responseA->assertStatus(429);

        auth()->forgetGuards();

        $responseB = $this->withHeader('Authorization', 'Bearer '.$this->tokenB)
            ->withServerVariables(['REMOTE_ADDR' => $sharedIp])
            ->getJson('/api/core/debug-auth');
        $responseB->assertStatus(200);
    }

    public function test_unauthenticated_guest_requests_are_rate_limited_per_ip(): void
    {
        config(['app.rate_limit' => 3]);

        $guestIp = '192.168.100.55';

        for ($i = 0; $i < 3; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => $guestIp])
                ->getJson('/api/backup/run', ['X-Backup-Key' => 'invalid']);
            $response->assertStatus(403);
        }

        $response = $this->withServerVariables(['REMOTE_ADDR' => $guestIp])
            ->getJson('/api/backup/run', ['X-Backup-Key' => 'invalid']);

        $response->assertStatus(429);
    }

    public function test_invalid_bearer_token_falls_back_to_ip_rate_limiting(): void
    {
        config(['app.rate_limit' => 3]);

        $guestIp = '192.168.100.88';

        for ($i = 0; $i < 3; $i++) {
            $response = $this->withHeader('Authorization', 'Bearer 999|invalidTokenStringThatDoesNotExist')
                ->withServerVariables(['REMOTE_ADDR' => $guestIp])
                ->getJson('/api/core/debug-auth');
            $response->assertStatus(401);
        }

        $response = $this->withHeader('Authorization', 'Bearer 999|invalidTokenStringThatDoesNotExist')
            ->withServerVariables(['REMOTE_ADDR' => $guestIp])
            ->getJson('/api/core/debug-auth');

        $response->assertStatus(429);
    }

    public function test_login_specific_throttle_remains_active(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/core/auth/login', [
                'username' => 'nonexistent_user',
                'password' => 'wrong_password',
            ]);
        }

        $response = $this->postJson('/api/core/auth/login', [
            'username' => 'nonexistent_user',
            'password' => 'wrong_password',
        ]);

        $response->assertStatus(429);
    }

    public function test_health_check_route_is_not_throttled_by_api_rate_limiter(): void
    {
        config(['app.rate_limit' => 2]);

        for ($i = 0; $i < 5; $i++) {
            $response = $this->get('/up');
            $response->assertStatus(200);
        }
    }
}
