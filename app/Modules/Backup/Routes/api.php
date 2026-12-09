<?php

use App\Modules\Backup\Http\Controllers\BackupController;
use Illuminate\Support\Facades\Route;

Route::get('/backup/run', [BackupController::class, 'runBackup'])->name('api.backup.run');
