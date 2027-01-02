<?php

namespace App\Modules\Backup\Console\Commands;

use App\Modules\Backup\Models\BackupLog;
use App\Modules\Backup\Services\BackupEngineService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RunBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Melakukan backup database ke penyimpanan lokal';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Mark as running in cache to disable the UI button
        Cache::put('backup_running_status', true, now()->addMinutes(15));

        $this->info('=== Memulai Proses Backup Database ===');

        $target = 'local';
        $logId = Str::uuid()->toString();

        $localFilePath = '';
        $filename = '';

        try {
            $localFilePath = BackupEngineService::run();
            $filename = basename($localFilePath);
            $sizeBytes = File::size($localFilePath);
            $this->info("Backup lokal berhasil dibuat: $filename (".round($sizeBytes / 1024 / 1024, 2).' MB)');

            BackupLog::create([
                'id' => $logId,
                'filename' => $filename,
                'target' => $target,
                'status' => 'success',
                'size_bytes' => $sizeBytes,
                'error_message' => null,
            ]);

            $this->info('Backup selesai dengan sukses!');
            Cache::forget('backup_running_status');

            return 0;

        } catch (Exception $e) {
            $this->error('Backup gagal dijalankan: '.$e->getMessage());
            Log::error('Console Backup Command Error: '.$e->getMessage());

            // Cleanup local file if failed
            if (! empty($localFilePath) && File::exists($localFilePath) && $target === 'drive') {
                File::delete($localFilePath);
            }

            // Log Failure
            BackupLog::create([
                'id' => $logId,
                'filename' => $filename ?: 'backup-failed-'.date('Ymd-His').'.sql',
                'target' => $target,
                'status' => 'failed',
                'size_bytes' => (! empty($localFilePath) && File::exists($localFilePath)) ? File::size($localFilePath) : 0,
                'error_message' => $e->getMessage(),
            ]);

            Cache::forget('backup_running_status');

            return 1;
        }
    }
}
