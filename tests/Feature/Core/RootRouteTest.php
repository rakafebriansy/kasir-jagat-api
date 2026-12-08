<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RootRouteTest extends TestCase
{
    use RefreshDatabase;

    private const REPEATED_PROBE_COUNT = 100;

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
    }

    public function test_get_root_preserves_the_json_contract_without_cookies(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertExactJson(['message' => 'Welcome to Kasir Jagat API'])
            ->assertHeader('Content-Type', 'application/json')
            ->assertCookieMissing(config('session.cookie'))
            ->assertCookieMissing('XSRF-TOKEN')
            ->assertHeaderMissing('Set-Cookie');
    }

    public function test_get_root_does_not_create_a_database_session_or_execute_queries(): void
    {
        $sessionCount = DB::table('sessions')->count();
        DB::enableQueryLog();

        $this->get('/')->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame([], $queries);
        $this->assertDatabaseCount('sessions', $sessionCount);
    }

    public function test_head_root_is_stateless_and_has_no_body(): void
    {
        $sessionCount = DB::table('sessions')->count();

        $this->head('/')
            ->assertOk()
            ->assertContent('')
            ->assertHeaderMissing('Set-Cookie');

        $this->assertDatabaseCount('sessions', $sessionCount);
    }

    public function test_head_health_is_stateless_and_has_no_body(): void
    {
        $sessionCount = DB::table('sessions')->count();

        $this->head('/up')
            ->assertOk()
            ->assertContent('')
            ->assertHeaderMissing('Set-Cookie');

        $this->assertDatabaseCount('sessions', $sessionCount);
    }

    public function test_root_does_not_read_refresh_or_collect_an_existing_session(): void
    {
        $this->freezeTime();
        $sessionId = str_repeat('a', 40);
        $session = [
            'id' => $sessionId,
            'user_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Legacy probe',
            'payload' => base64_encode(serialize(['probe' => 'existing'])),
            'last_activity' => now()->subMinutes(config('session.lifetime') + 1)->timestamp,
        ];
        DB::table('sessions')->insert($session);
        config(['session.lottery' => [100, 100]]);
        DB::enableQueryLog();

        $this->withCookie(config('session.cookie'), $sessionId)
            ->get('/')
            ->assertOk()
            ->assertHeaderMissing('Set-Cookie');

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertSame([], $queries);
        $this->assertDatabaseHas('sessions', $session);
        $this->assertDatabaseCount('sessions', 1);
    }

    public function test_root_ignores_malformed_session_and_csrf_cookies(): void
    {
        $this->withUnencryptedCookies([
            config('session.cookie') => 'invalid-encrypted-session',
            'XSRF-TOKEN' => 'invalid-encrypted-token',
        ])->get('/')
            ->assertOk()
            ->assertExactJson(['message' => 'Welcome to Kasir Jagat API'])
            ->assertHeaderMissing('Set-Cookie');

        $this->assertDatabaseCount('sessions', 0);
    }

    public function test_root_with_query_parameters_remains_stateless(): void
    {
        $this->get('/?foo=bar&probe=%3Cscript%3E&client=legacy')
            ->assertOk()
            ->assertExactJson(['message' => 'Welcome to Kasir Jagat API'])
            ->assertHeaderMissing('Set-Cookie');

        $this->assertDatabaseCount('sessions', 0);
    }

    public function test_root_returns_json_even_when_the_client_accepts_html(): void
    {
        $this->get('/', ['Accept' => 'text/html'])
            ->assertOk()
            ->assertExactJson(['message' => 'Welcome to Kasir Jagat API'])
            ->assertHeader('Content-Type', 'application/json')
            ->assertHeaderMissing('Set-Cookie');

        $this->assertDatabaseCount('sessions', 0);
    }

    public function test_post_root_remains_disallowed_without_creating_a_session(): void
    {
        $this->postJson('/')
            ->assertMethodNotAllowed()
            ->assertHeaderMissing('Set-Cookie');

        $this->assertDatabaseCount('sessions', 0);
    }

    public function test_options_root_advertises_read_only_methods_without_creating_a_session(): void
    {
        $this->options('/')
            ->assertOk()
            ->assertHeader('Allow', 'GET,HEAD')
            ->assertHeaderMissing('Set-Cookie');

        $this->assertDatabaseCount('sessions', 0);
    }

    public function test_repeated_cookieless_probes_do_not_accumulate_sessions(): void
    {
        for ($probe = 0; $probe < self::REPEATED_PROBE_COUNT; $probe++) {
            $this->get('/')
                ->assertOk()
                ->assertExactJson(['message' => 'Welcome to Kasir Jagat API'])
                ->assertHeaderMissing('Set-Cookie');
        }

        $this->assertDatabaseCount('sessions', 0);
    }

    public function test_probes_do_not_require_an_available_session_database(): void
    {
        config([
            'database.connections.unavailable-session' => array_replace(config('database.connections.mysql'), [
                'host' => '127.0.0.1',
                'port' => 1,
                'unix_socket' => '',
            ]),
            'session.connection' => 'unavailable-session',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertExactJson(['message' => 'Welcome to Kasir Jagat API'])
            ->assertHeaderMissing('Set-Cookie');

        $this->head('/')->assertOk()->assertHeaderMissing('Set-Cookie');
        $this->head('/up')->assertOk()->assertHeaderMissing('Set-Cookie');
    }

    public function test_root_does_not_emit_queued_cookies(): void
    {
        Cookie::queue('probe-cookie', 'queued-value');

        $this->get('/')
            ->assertOk()
            ->assertCookieMissing('probe-cookie')
            ->assertHeaderMissing('Set-Cookie');
    }

    public function test_backup_still_starts_a_database_session_and_sets_cookies(): void
    {
        $sessionCount = DB::table('sessions')->count();

        $this->get('/backup')
            ->assertOk()
            ->assertCookie(config('session.cookie'))
            ->assertCookie('XSRF-TOKEN');

        $this->assertDatabaseCount('sessions', $sessionCount + 1);
    }

    public function test_setup_remains_fail_closed_and_stateless(): void
    {
        config(['app.setup_token' => null]);

        $this->get('/setup')
            ->assertNotFound()
            ->assertHeaderMissing('Set-Cookie');

        $this->assertDatabaseCount('sessions', 0);
    }
}
