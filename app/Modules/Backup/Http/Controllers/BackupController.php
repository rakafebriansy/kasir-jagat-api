<?php

namespace App\Modules\Backup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Backup\Models\BackupLog;
use App\Modules\Backup\Models\BackupSetting;
use App\Modules\Backup\Services\BackupEngineService;
use App\Modules\Backup\Services\GoogleDriveService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class BackupController extends Controller
{
    /**
     * Display configuration dashboard
     */
    public function index()
    {
        $setting = BackupSetting::firstOrCreate(
            ['id' => 'default'],
            [
                'backup_target' => 'local',
                'backup_hour' => 2,
                'backup_minute' => 0,
                'secret_key' => \Illuminate\Support\Str::random(32)
            ]
        );

        $logs = BackupLog::orderBy('created_at', 'desc')->take(50)->get();

        return view('Backup::config', compact('setting', 'logs'));
    }

    /**
     * Save backup settings
     */
    public function saveSettings(Request $request)
    {
        $request->validate([
            'backup_target' => 'required|in:local,drive,both',
            'backup_hour' => 'required|integer|min:0|max:23',
            'backup_minute' => 'required|integer|min:0|max:59',
            'google_drive_folder_id' => 'nullable|string|max:100',
            'google_service_account_json' => 'nullable|string',
        ]);

        $setting = BackupSetting::firstOrNew(['id' => 'default']);
        $setting->backup_target = $request->backup_target;
        $setting->backup_hour = $request->backup_hour;
        $setting->backup_minute = $request->backup_minute;
        $setting->google_drive_folder_id = $request->google_drive_folder_id;

        if ($request->has('google_service_account_json') && !empty($request->google_service_account_json)) {
            // Validate JSON format
            $json = json_decode($request->google_service_account_json, true);
            if (!$json) {
                return redirect()->back()->withErrors(['google_service_account_json' => 'Format JSON Google Service Account tidak valid.'])->withInput();
            }
            $setting->google_service_account_json = $request->google_service_account_json;
        }

        // Generate key if missing
        if (empty($setting->secret_key)) {
            $setting->secret_key = \Illuminate\Support\Str::random(32);
        }

        $setting->save();

        return redirect()->back()->with('success', 'Pengaturan backup berhasil disimpan.');
    }

    /**
     * Trigger backup (manually or via cPanel cron webhook)
     */
    public function runBackup(Request $request)
    {
        $setting = BackupSetting::first();
        $isWebhook = $request->has('key');

        // Webhook authentication check
        if ($isWebhook) {
            if (!$setting || $request->query('key') !== $setting->secret_key) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kunci rahasia (secret key) tidak valid.'
                ], 403);
            }
        }

        $localFilePath = '';
        $filename = '';
        $target = $setting ? $setting->backup_target : 'local';
        $logId = \Illuminate\Support\Str::uuid()->toString();

        try {
            // 1. Run database backup to local
            $localFilePath = BackupEngineService::run();
            $filename = basename($localFilePath);
            $sizeBytes = File::size($localFilePath);

            // 2. Process Google Drive upload if required
            $driveFileId = null;
            if ($target === 'drive' || $target === 'both') {
                if (empty($setting->google_service_account_json)) {
                    throw new Exception("Google Service Account JSON belum dikonfigurasi.");
                }

                $accessToken = GoogleDriveService::getAccessToken(
                    $setting->google_service_account_json
                );

                $driveFileId = GoogleDriveService::uploadFile(
                    $accessToken,
                    $localFilePath,
                    $filename,
                    $setting->google_drive_folder_id
                );
            }

            // 3. Delete local copy if target is 'drive' ONLY (to save hosting space)
            if ($target === 'drive' && File::exists($localFilePath)) {
                File::delete($localFilePath);
            }

            // 4. Log successful backup
            BackupLog::create([
                'id' => $logId,
                'filename' => $filename,
                'target' => $target,
                'status' => 'success',
                'size_bytes' => $sizeBytes,
                'error_message' => null
            ]);

            if ($isWebhook) {
                return response()->json([
                    'success' => true,
                    'message' => 'Backup berhasil dijalankan.',
                    'filename' => $filename,
                    'target' => $target,
                    'size' => $sizeBytes,
                    'drive_file_id' => $driveFileId
                ]);
            }

            return redirect()->back()->with('success', 'Backup database berhasil diselesaikan.');

        } catch (Exception $e) {
            Log::error("Backup Error: " . $e->getMessage());

            // Clean up file if failed halfway
            if (!empty($localFilePath) && File::exists($localFilePath) && $target === 'drive') {
                File::delete($localFilePath);
            }

            // Log failed backup
            BackupLog::create([
                'id' => $logId,
                'filename' => $filename ?: 'backup-failed-' . date('Ymd-His') . '.sql',
                'target' => $target,
                'status' => 'failed',
                'size_bytes' => !empty($localFilePath) && File::exists($localFilePath) ? File::size($localFilePath) : 0,
                'error_message' => $e->getMessage()
            ]);

            if ($isWebhook) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal melakukan backup: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->back()->with('error', 'Gagal melakukan backup: ' . $e->getMessage());
        }
    }

    /**
     * Download local backup file
     */
    public function downloadBackup($id)
    {
        $log = BackupLog::findOrFail($id);
        $filePath = storage_path('app/backups/' . $log->filename);

        if (!File::exists($filePath)) {
            return redirect()->back()->with('error', 'File backup tidak ditemukan atau sudah dihapus dari server lokal.');
        }

        return response()->download($filePath);
    }

    /**
     * Delete backup log & local file
     */
    public function deleteBackup($id)
    {
        $log = BackupLog::findOrFail($id);
        $filePath = storage_path('app/backups/' . $log->filename);

        if (File::exists($filePath)) {
            File::delete($filePath);
        }

        $log->delete();

        return redirect()->back()->with('success', 'Catatan backup dan file terkait berhasil dihapus.');
    }
}
