<?php

namespace App\Modules\Backup\Console\Commands;

use App\Modules\Backup\Models\BackupLog;
use App\Modules\Backup\Models\BackupSetting;
use App\Modules\Backup\Services\BackupEngineService;
use App\Modules\Backup\Services\GoogleDriveService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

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
    protected $description = 'Melakukan backup database ke lokal dan/atau Google Drive';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("=== Memulai Proses Backup Database ===");
        
        $setting = BackupSetting::first();
        $target = $setting ? $setting->backup_target : 'local';
        $logId = \Illuminate\Support\Str::uuid()->toString();

        $localFilePath = '';
        $filename = '';

        try {
            // 1. Run core database dump
            $localFilePath = BackupEngineService::run();
            $filename = basename($localFilePath);
            $sizeBytes = File::size($localFilePath);
            $this->info("Backup lokal berhasil dibuat: $filename (" . round($sizeBytes / 1024 / 1024, 2) . " MB)");

            // 2. Google Drive upload if target includes drive
            $driveFileId = null;
            if ($target === 'drive' || $target === 'both') {
                if (!$setting || empty($setting->google_service_account_json)) {
                    throw new Exception("Google Service Account JSON belum dikonfigurasi.");
                }

                $this->info("Mengupload backup ke Google Drive...");
                $accessToken = GoogleDriveService::getAccessToken(
                    $setting->google_service_account_json
                );

                $driveFileId = GoogleDriveService::uploadFile(
                    $accessToken,
                    $localFilePath,
                    $filename,
                    $setting->google_drive_folder_id
                );
                $this->info("Berhasil diupload ke Google Drive. File ID: $driveFileId");
            }

            // 3. Clean up local copy if drive ONLY
            if ($target === 'drive' && File::exists($localFilePath)) {
                File::delete($localFilePath);
                $this->info("Membersihkan copy backup lokal (mode Target: Drive Saja).");
            }

            // 4. Log Success
            BackupLog::create([
                'id' => $logId,
                'filename' => $filename,
                'target' => $target,
                'status' => 'success',
                'size_bytes' => $sizeBytes,
                'error_message' => null
            ]);

            $this->info("Backup selesai dengan sukses!");
            return 0;

        } catch (Exception $e) {
            $this->error("Backup gagal dijalankan: " . $e->getMessage());
            Log::error("Console Backup Command Error: " . $e->getMessage());

            // Cleanup local file if failed
            if (!empty($localFilePath) && File::exists($localFilePath) && $target === 'drive') {
                File::delete($localFilePath);
            }

            // Log Failure
            BackupLog::create([
                'id' => $logId,
                'filename' => $filename ?: 'backup-failed-' . date('Ymd-His') . '.sql',
                'target' => $target,
                'status' => 'failed',
                'size_bytes' => (!empty($localFilePath) && File::exists($localFilePath)) ? File::size($localFilePath) : 0,
                'error_message' => $e->getMessage()
            ]);

            return 1;
        }
    }
}
