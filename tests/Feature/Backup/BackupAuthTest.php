<?php

namespace Tests\Feature\Backup;

use App\Modules\Backup\Models\BackupLog;
use App\Modules\Backup\Models\BackupSetting;
use App\Modules\Backup\Services\BackupProcessLauncher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupAuthTest extends TestCase
{
    use RefreshDatabase;

    private object $fakeLauncher;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.backup_password' => null]);

        $this->fakeLauncher = new class extends BackupProcessLauncher
        {
            public bool $available = true;

            public int $launches = 0;

            public function isAvailable(): bool
            {
                return $this->available;
            }

            public function launch(): void
            {
                $this->launches++;
            }
        };

        $this->app->instance(BackupProcessLauncher::class, $this->fakeLauncher);
    }

    public function test_backup_login_fails_when_password_not_configured_even_with_old_default_password(): void
    {
        config(['app.backup_password' => null]);

        $response = $this->post('/backup/auth', [
            'password' => 'adminjagat123',
        ]);

        $this->assertFalse(session('backup_authenticated', false));
        $response->assertSessionHas('error');
    }

    public function test_backup_login_succeeds_with_configured_password(): void
    {
        config(['app.backup_password' => 'secure-backup-pass-987']);

        $response = $this->post('/backup/auth', [
            'password' => 'secure-backup-pass-987',
        ]);

        $response->assertRedirect(route('backup.index'));
        $this->assertTrue(session('backup_authenticated'));
    }

    public function test_backup_download_requires_authentication(): void
    {
        $response = $this->get('/backup/dummy-id/download');

        $response->assertRedirect(route('backup.index'));
    }

    public function test_backup_delete_requires_authentication(): void
    {
        $response = $this->delete('/backup/dummy-id');

        $response->assertRedirect(route('backup.index'));
    }

    public function test_backup_save_settings_requires_authentication(): void
    {
        $response = $this->post('/backup/settings', [
            'backup_target' => 'local',
            'backup_frequency' => 'daily',
            'backup_hour' => 2,
            'backup_minute' => 0,
        ]);

        $response->assertRedirect(route('backup.index'));
    }

    public function test_backup_run_manual_requires_authentication(): void
    {
        $response = $this->post('/backup/run');

        $response->assertRedirect(route('backup.index'));
    }

    public function test_backup_auth_is_rate_limited(): void
    {
        config(['app.backup_password' => 'secure-backup-pass-987']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/backup/auth', ['password' => 'wrong-pass']);
        }

        $response = $this->post('/backup/auth', ['password' => 'wrong-pass']);

        $response->assertStatus(429);
    }

    public function test_backup_webhook_fails_with_missing_or_invalid_key(): void
    {
        BackupSetting::updateOrCreate(
            ['id' => 'default'],
            ['secret_key' => 'valid-secret-key-abcdef']
        );

        $this->getJson('/api/backup/run')->assertStatus(403);

        $this->getJson('/api/backup/run', ['X-Backup-Key' => 'wrong-key'])->assertStatus(403);

        $this->getJson('/api/backup/run?key=valid-secret-key-abcdef')->assertStatus(403);
    }

    public function test_backup_webhook_succeeds_with_valid_key_header_and_double_prefix_returns_404(): void
    {
        BackupSetting::updateOrCreate(
            ['id' => 'default'],
            ['secret_key' => 'valid-secret-key-abcdef']
        );

        $this->getJson('/api/api/backup/run', ['X-Backup-Key' => 'valid-secret-key-abcdef'])
            ->assertStatus(404);

        $response = $this->getJson('/api/backup/run', ['X-Backup-Key' => 'valid-secret-key-abcdef']);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
        $this->assertSame(1, $this->fakeLauncher->launches);
    }

    public function test_backup_webhook_returns_503_when_process_launcher_is_unavailable(): void
    {
        BackupSetting::updateOrCreate(
            ['id' => 'default'],
            ['secret_key' => 'valid-secret-key-abcdef']
        );
        $this->fakeLauncher->available = false;

        $this->getJson('/api/backup/run', ['X-Backup-Key' => 'valid-secret-key-abcdef'])
            ->assertStatus(503)
            ->assertJson([
                'success' => false,
            ]);
        $this->assertSame(0, $this->fakeLauncher->launches);
    }

    public function test_manual_backup_run_redirects_with_error_when_process_launcher_is_unavailable(): void
    {
        $this->fakeLauncher->available = false;

        $this->withSession(['backup_authenticated' => true])
            ->post('/backup/run?key=ignored')
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(0, $this->fakeLauncher->launches);
    }

    public function test_backup_webhook_skips_launch_when_backup_is_already_running(): void
    {
        BackupSetting::updateOrCreate(
            ['id' => 'default'],
            ['secret_key' => 'valid-secret-key-abcdef']
        );
        Cache::put('backup_running_status', true, 60);

        $this->getJson('/api/backup/run', ['X-Backup-Key' => 'valid-secret-key-abcdef'])
            ->assertStatus(200)
            ->assertJson([
                'success' => false,
                'message' => 'Backup is already running.',
            ]);
        $this->assertSame(0, $this->fakeLauncher->launches);
    }

    public function test_backup_login_with_unicode_and_special_character_password(): void
    {
        $complexPassword = 'P@ssw0rd™_🔒_KASIR_2026!#$';
        config(['app.backup_password' => $complexPassword]);

        $response = $this->post('/backup/auth', [
            'password' => $complexPassword,
        ]);

        $response->assertRedirect(route('backup.index'));
        $this->assertTrue(session('backup_authenticated'));
    }

    public function test_backup_webhook_fails_when_key_header_is_empty_string(): void
    {
        BackupSetting::updateOrCreate(
            ['id' => 'default'],
            ['secret_key' => 'valid-secret-key-abcdef']
        );

        $response = $this->getJson('/api/backup/run', ['X-Backup-Key' => '']);
        $response->assertStatus(403);
    }

    public function test_backup_webhook_fails_when_backup_settings_is_null(): void
    {
        BackupSetting::query()->delete();

        $response = $this->getJson('/api/backup/run', ['X-Backup-Key' => 'some-random-key']);
        $response->assertStatus(403);
    }

    public function test_backup_config_view_shows_artisan_recommendation_and_header_webhook(): void
    {
        BackupSetting::updateOrCreate(
            ['id' => 'default'],
            ['secret_key' => 'valid-secret-key-abcdef']
        );

        $this->withSession(['backup_authenticated' => true])
            ->get('/backup')
            ->assertOk()
            ->assertSee('X-Backup-Key')
            ->assertDontSee('/api/backup/run?key=');
    }

    public function test_backup_config_view_hides_telegram_backup_options(): void
    {
        BackupSetting::updateOrCreate(
            ['id' => 'default'],
            ['secret_key' => 'valid-secret-key-abcdef']
        );

        $this->withSession(['backup_authenticated' => true])
            ->get('/backup')
            ->assertOk()
            ->assertSee('Local Only')
            ->assertDontSee('Telegram Bot')
            ->assertDontSee('telegram_bot_token')
            ->assertDontSee('telegram_chat_id');
    }

    public function test_backup_save_settings_only_accepts_local_target(): void
    {
        $this->withSession(['backup_authenticated' => true])
            ->post('/backup/settings', [
                'backup_target' => 'drive',
                'backup_frequency' => 'daily',
                'backup_hour' => 2,
                'backup_minute' => 0,
                'telegram_bot_token' => '123:token',
                'telegram_chat_id' => '-100123',
            ])
            ->assertSessionHasErrors('backup_target');

        $this->withSession(['backup_authenticated' => true])
            ->post('/backup/settings', [
                'backup_target' => 'both',
                'backup_frequency' => 'daily',
                'backup_hour' => 2,
                'backup_minute' => 0,
            ])
            ->assertSessionHasErrors('backup_target');

        $this->withSession(['backup_authenticated' => true])
            ->post('/backup/settings', [
                'backup_target' => 'local',
                'backup_frequency' => 'weekly',
                'backup_day' => 0,
                'backup_hour' => 3,
                'backup_minute' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('backup_settings', [
            'id' => 'default',
            'backup_target' => 'local',
            'backup_frequency' => 'weekly',
        ]);
    }

    public function test_backup_run_command_ignores_legacy_telegram_target(): void
    {
        BackupSetting::updateOrCreate(
            ['id' => 'default'],
            [
                'backup_target' => 'drive',
                'secret_key' => 'valid-secret-key-abcdef',
            ]
        );

        $exitCode = $this->artisan('backup:run')->run();

        $log = BackupLog::latest('created_at')->first();
        $this->assertNotNull($log);
        $this->assertSame('local', $log->target);
        $this->assertStringNotContainsString('Telegram', (string) $log->error_message);

        if (DB::getDriverName() === 'mysql') {
            $this->assertSame(0, $exitCode);
            $this->assertSame('success', $log->status);
            $backupPath = storage_path('app/backups/'.$log->filename);
            if (File::exists($backupPath)) {
                File::delete($backupPath);
            }
        }
    }

    public function test_unauthenticated_ajax_request_returns_401(): void
    {
        $response = $this->getJson('/backup/some-uuid/download');
        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.',
            ]);
    }
}
