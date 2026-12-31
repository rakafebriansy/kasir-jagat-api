<?php

namespace Tests\Feature\Backup;

use App\Modules\Backup\Services\BackupEngineService;
use Tests\TestCase;

class BackupDumpCommandTest extends TestCase
{
    public function test_mysqldump_command_uses_single_transaction_and_result_file_without_shell_redirect(): void
    {
        config([
            'database.connections.mysql.host' => 'db',
            'database.connections.mysql.port' => 3306,
            'database.connections.mysql.username' => 'kasir_jagat',
            'database.connections.mysql.password' => 's3cr3t!pass',
            'database.connections.mysql.database' => 'kasir_jagat',
        ]);

        $this->assertTrue(method_exists(BackupEngineService::class, 'buildMysqldumpCommand'));

        $filePath = '/var/www/html/storage/app/backups/backup-test.sql';

        $mysqlCommand = BackupEngineService::buildMysqldumpCommand($filePath, false);
        $this->assertStringStartsWith('mysqldump ', $mysqlCommand);
        $this->assertStringContainsString('--single-transaction', $mysqlCommand);
        $this->assertStringContainsString('--no-tablespaces', $mysqlCommand);
        $this->assertStringContainsString('--result-file='.escapeshellarg($filePath), $mysqlCommand);
        $this->assertStringNotContainsString(' > ', $mysqlCommand);
        $this->assertStringContainsString(escapeshellarg('kasir_jagat'), $mysqlCommand);

        $mariaCommand = BackupEngineService::buildMysqldumpCommand($filePath, true);
        $this->assertStringStartsWith('mariadb-dump ', $mariaCommand);
        $this->assertStringContainsString('--single-transaction', $mariaCommand);
        $this->assertStringContainsString('--no-tablespaces', $mariaCommand);
        $this->assertStringContainsString('--skip-ssl-verify-server-cert', $mariaCommand);
        $this->assertStringContainsString('--result-file='.escapeshellarg($filePath), $mariaCommand);
        $this->assertStringNotContainsString(' > ', $mariaCommand);
    }
}
