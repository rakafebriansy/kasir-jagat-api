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
     * Authenticate for backup dashboard
     */
    public function authenticate(Request $request)
    {
        $request->validate(['password' => 'required|string']);
        // Use a simple hardcoded password or check against a config/env variable.
        // For security, we'll check against a static secure password or admin user.
        // Since we don't know the admin password here easily, let's use a config 'app.backup_password' or fallback
        $correctPassword = config('app.backup_password', 'adminjagat123');
        
        if ($request->password === $correctPassword) {
            session(['backup_authenticated' => true]);
            return redirect()->route('backup.index');
        }
        
        return redirect()->back()->with('error', 'Password salah.');
    }

    /**
     * Display configuration dashboard
     */
    public function index(Request $request)
    {
        if (!session('backup_authenticated')) {
            return view('Backup::login');
        }

        $setting = BackupSetting::firstOrCreate(
            ['id' => 'default'],
            [
                'backup_target' => 'local',
                'backup_frequency' => 'daily',
                'backup_day' => 1,
                'backup_hour' => 2,
                'backup_minute' => 0,
                'secret_key' => \Illuminate\Support\Str::random(32)
            ]
        );

        // Mask credentials for view
        $setting->has_folder_id = !empty($setting->google_drive_folder_id);
        $setting->has_service_json = !empty($setting->google_service_account_json);
        
        // Remove actual values before passing to view
        $setting->google_drive_folder_id = null;
        $setting->google_service_account_json = null;

        $logs = BackupLog::orderBy('created_at', 'desc')->take(50)->get();

        return view('Backup::config', compact('setting', 'logs'));
    }

    /**
     * Save backup settings
     */
    public function saveSettings(Request $request)
    {
        if (!session('backup_authenticated')) {
            return redirect()->route('backup.index');
        }

        $request->validate([
            'backup_target' => 'required|in:local,drive,both',
            'backup_frequency' => 'required|in:daily,weekly,monthly',
            'backup_day' => 'nullable|integer|min:0|max:31',
            'backup_hour' => 'required|integer|min:0|max:23',
            'backup_minute' => 'required|integer|min:0|max:59',
            'google_drive_folder_id' => 'nullable|string|max:100',
            'google_service_account_json' => 'nullable|string',
        ]);

        $setting = BackupSetting::firstOrNew(['id' => 'default']);

        // Custom validation for Google Drive credentials when target is drive or both
        if ($request->backup_target === 'drive' || $request->backup_target === 'both') {
            $hasFolder = !empty($setting->google_drive_folder_id) || !empty($request->google_drive_folder_id);
            $hasJson = !empty($setting->google_service_account_json) || !empty($request->google_service_account_json);

            if (!$hasFolder || !$hasJson) {
                $errors = [];
                if (!$hasFolder) {
                    $errors['google_drive_folder_id'] = 'ID Folder Google Drive wajib diisi jika memilih target Drive/Keduanya.';
                }
                if (!$hasJson) {
                    $errors['google_service_account_json'] = 'Google Service Account JSON wajib diisi jika memilih target Drive/Keduanya.';
                }
                return redirect()->back()->withErrors($errors)->withInput();
            }
        }

        $setting->backup_target = $request->backup_target;
        $setting->backup_frequency = $request->backup_frequency;
        $setting->backup_day = $request->backup_frequency === 'daily' ? 1 : ($request->backup_day ?? 1);
        $setting->backup_hour = $request->backup_hour;
        $setting->backup_minute = $request->backup_minute;
        
        if ($request->has('google_drive_folder_id') && !empty($request->google_drive_folder_id)) {
            $setting->google_drive_folder_id = $request->google_drive_folder_id;
        }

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
        // Set maximum execution time limit to 5 minutes to prevent gateway timeout
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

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
