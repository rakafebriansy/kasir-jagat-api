<?php

namespace App\Modules\Backup\Console\Commands;

use App\Modules\Backup\Models\BackupLog;
use App\Modules\Backup\Models\BackupSetting;
use App\Modules\Backup\Services\BackupEngineService;
use App\Modules\Backup\Services\TelegramService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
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
    protected $description = 'Melakukan backup database ke lokal dan/atau Telegram Bot';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Mark as running in cache to disable the UI button
        Cache::put('backup_running_status', true, now()->addMinutes(15));
        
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

            // 2. Telegram upload if target includes drive
            if ($target === 'drive' || $target === 'both') {
                if (!$setting || empty($setting->telegram_bot_token) || empty($setting->telegram_chat_id)) {
                    throw new Exception("Telegram Bot Token atau Chat ID belum dikonfigurasi.");
                }

                $this->info("Mengupload backup ke Telegram...");
                
                $chunkSize = 45 * 1024 * 1024; // 45 MB max per file for Telegram API
                $totalChunks = ceil($sizeBytes / $chunkSize);
                
                TelegramService::sendMessage(
                    $setting->telegram_bot_token,
                    $setting->telegram_chat_id,
                    "📦 *Memulai Backup Database*\n\n" .
                    "Nama File: `$filename`\n" .
                    "Ukuran: *" . round($sizeBytes / 1024 / 1024, 2) . " MB*\n" .
                    "Total Bagian: *$totalChunks parts*"
                );

                if ($totalChunks > 1) {
                    $handle = fopen($localFilePath, 'rb');
                    $part = 1;
                    while (!feof($handle)) {
                        $chunkData = fread($handle, $chunkSize);
                        if ($chunkData) {
                            $chunkFilename = $localFilePath . ".part$part";
                            file_put_contents($chunkFilename, $chunkData);
                            
                            $this->info("Mengupload part $part/$totalChunks...");
                            TelegramService::sendDocument(
                                $setting->telegram_bot_token,
                                $setting->telegram_chat_id,
                                $chunkFilename,
                                "📄 Part $part/$totalChunks: `$filename`"
                            );
                            
                            unlink($chunkFilename);
                            $part++;
                        }
                    }
                    fclose($handle);
                } else {
                    TelegramService::sendDocument(
                        $setting->telegram_bot_token,
                        $setting->telegram_chat_id,
                        $localFilePath,
                        "✅ Backup Selesai: `$filename`"
                    );
                }
                
                $this->info("Berhasil diupload ke Telegram.");
            }

            // 3. Clean up local copy if drive ONLY (we keep using 'drive' string in DB for compatibility)
            if ($target === 'drive' && File::exists($localFilePath)) {
                File::delete($localFilePath);
                $this->info("Membersihkan copy backup lokal (mode Target: Cloud Saja).");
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
            Cache::forget('backup_running_status');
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

            Cache::forget('backup_running_status');
            return 1;
        }
    }
}
