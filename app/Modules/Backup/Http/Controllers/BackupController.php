<?php

namespace App\Modules\Backup\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Backup\Models\BackupLog;
use App\Modules\Backup\Models\BackupSetting;
use App\Modules\Backup\Services\BackupProcessLauncher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BackupController extends Controller
{
    /**
     * Authenticate for backup dashboard
     */
    public function authenticate(Request $request)
    {
        $request->validate(['password' => 'required|string']);
        $correctPassword = (string) config('app.backup_password');

        if ($correctPassword !== '' && is_string($request->password) && hash_equals($correctPassword, $request->password)) {
            $request->session()->regenerate();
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
        if (! session('backup_authenticated')) {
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
                'secret_key' => Str::random(32),
            ]
        );

        // Mask credentials for view
        $setting->has_folder_id = ! empty($setting->google_drive_folder_id);
        $setting->has_service_json = ! empty($setting->google_service_account_json);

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
        if (! session('backup_authenticated')) {
            return redirect()->route('backup.index');
        }

        $request->validate([
            'backup_target' => 'required|in:local,drive,both',
            'backup_frequency' => 'required|in:daily,weekly,monthly',
            'backup_day' => 'nullable|integer|min:0|max:31',
            'backup_hour' => 'required|integer|min:0|max:23',
            'backup_minute' => 'required|integer|min:0|max:59',
            'telegram_bot_token' => 'nullable|string',
            'telegram_chat_id' => 'nullable|string',
        ]);

        $setting = BackupSetting::firstOrNew(['id' => 'default']);

        // Custom validation for Telegram credentials when target is drive or both
        if ($request->backup_target === 'drive' || $request->backup_target === 'both') {
            $hasToken = ! empty($setting->telegram_bot_token) || ! empty($request->telegram_bot_token);
            $hasChat = ! empty($setting->telegram_chat_id) || ! empty($request->telegram_chat_id);

            if (! $hasToken || ! $hasChat) {
                $errors = [];
                if (! $hasToken) {
                    $errors['telegram_bot_token'] = 'Token Bot Telegram wajib diisi jika memilih target Cloud/Keduanya.';
                }
                if (! $hasChat) {
                    $errors['telegram_chat_id'] = 'Chat ID Telegram wajib diisi jika memilih target Cloud/Keduanya.';
                }

                return redirect()->back()->withErrors($errors)->withInput();
            }
        }

        $setting->backup_target = $request->backup_target;
        $setting->backup_frequency = $request->backup_frequency;
        $setting->backup_day = $request->backup_frequency === 'daily' ? 1 : ($request->backup_day ?? 1);
        $setting->backup_hour = $request->backup_hour;
        $setting->backup_minute = $request->backup_minute;

        if ($request->has('telegram_bot_token') && ! empty($request->telegram_bot_token)) {
            $setting->telegram_bot_token = $request->telegram_bot_token;
        }

        if ($request->has('telegram_chat_id') && ! empty($request->telegram_chat_id)) {
            $setting->telegram_chat_id = $request->telegram_chat_id;
        }

        // Generate key if missing
        if (empty($setting->secret_key)) {
            $setting->secret_key = Str::random(32);
        }

        $setting->save();

        return redirect()->back()->with('success', 'Pengaturan backup berhasil disimpan.');
    }

    /**
     * Trigger backup (manually or via cPanel cron webhook)
     */
    public function runBackup(Request $request, BackupProcessLauncher $launcher)
    {
        $setting = BackupSetting::first();
        $isWebhook = $request->is('api/*');

        if ($isWebhook) {
            $key = $request->header('X-Backup-Key');
            $configuredKey = $setting?->secret_key;

            if (empty($configuredKey) || ! is_string($key) || ! hash_equals($configuredKey, $key)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kunci rahasia (secret key) tidak valid.',
                ], 403);
            }
        }

        // Prevent overlapping backups
        if (Cache::has('backup_running_status')) {
            if ($isWebhook) {
                return response()->json(['success' => false, 'message' => 'Backup is already running.']);
            }

            return redirect()->back()->with('error', 'Proses backup masih berjalan di latar belakang. Harap tunggu.');
        }

        if (! $launcher->isAvailable()) {
            $message = 'Hosting menonaktifkan fungsi exec, sehingga backup tidak bisa dijalankan dari web. Gunakan cron PHP Artisan di halaman Backup.';
            if ($isWebhook) {
                return response()->json(['success' => false, 'message' => $message], 503);
            }

            return redirect()->back()->with('error', $message);
        }

        $launcher->launch();

        if ($isWebhook) {
            return response()->json([
                'success' => true,
                'message' => 'Backup process has been started in the background.',
            ]);
        }

        return redirect()->back()->with('success', 'Proses pencadangan sedang berjalan di latar belakang! Anda bisa menyegarkan (refresh) halaman ini beberapa saat lagi untuk melihat hasilnya di tabel log bawah.');
    }

    /**
     * Download local backup file
     */
    public function downloadBackup($id)
    {
        $log = BackupLog::findOrFail($id);
        $filePath = storage_path('app/backups/'.$log->filename);

        if (! File::exists($filePath)) {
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
        $filePath = storage_path('app/backups/'.$log->filename);

        if (File::exists($filePath)) {
            File::delete($filePath);
        }

        $log->delete();

        return redirect()->back()->with('success', 'Catatan backup dan file terkait berhasil dihapus.');
    }
}
