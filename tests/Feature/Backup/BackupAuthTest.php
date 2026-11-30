<?php

namespace Tests\Feature\Backup;

use App\Modules\Backup\Models\BackupSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackupAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.backup_password' => null]);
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

        // Missing key
        $response = $this->getJson('/api/api/backup/run');
        $response->assertStatus(403);

        // Invalid key
        $response = $this->getJson('/api/api/backup/run?key=wrong-key');
        $response->assertStatus(403);
    }

    public function test_backup_webhook_succeeds_with_valid_key(): void
    {
        BackupSetting::updateOrCreate(
            ['id' => 'default'],
            ['secret_key' => 'valid-secret-key-abcdef']
        );

        $response = $this->getJson('/api/api/backup/run?key=valid-secret-key-abcdef');
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);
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

    public function test_backup_webhook_fails_when_key_parameter_is_empty_string(): void
    {
        BackupSetting::updateOrCreate(
            ['id' => 'default'],
            ['secret_key' => 'valid-secret-key-abcdef']
        );

        $response = $this->getJson('/api/api/backup/run?key=');
        $response->assertStatus(403);
    }

    public function test_backup_webhook_fails_when_backup_settings_is_null(): void
    {
        BackupSetting::query()->delete();

        $response = $this->getJson('/api/api/backup/run?key=some-random-key');
        $response->assertStatus(403);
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
