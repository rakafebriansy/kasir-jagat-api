<?php

use App\Modules\Backup\Http\Controllers\BackupController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
    Route::post('/backup/auth', [BackupController::class, 'authenticate'])->middleware('throttle:5,1')->name('backup.auth');

    Route::middleware('backup.auth')->group(function () {
        Route::post('/backup/settings', [BackupController::class, 'saveSettings'])->name('backup.settings.save');
        Route::post('/backup/run', [BackupController::class, 'runBackup'])->name('backup.run');
        Route::get('/backup/{id}/download', [BackupController::class, 'downloadBackup'])->name('backup.download');
        Route::delete('/backup/{id}', [BackupController::class, 'deleteBackup'])->name('backup.delete');
    });
});
