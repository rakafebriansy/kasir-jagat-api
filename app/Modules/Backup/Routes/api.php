<?php

use App\Modules\Backup\Http\Controllers\BackupController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    // SECURE WEBHOOK: Can be triggered via cPanel cron job with ?key=SECRET_KEY
    Route::get('/backup/run', [BackupController::class, 'runBackup'])->name('api.backup.run');
});
