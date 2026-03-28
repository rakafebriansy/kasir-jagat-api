<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Core\Http\Controllers\CoreController;

Route::prefix('api/core')
    ->middleware(['api', 'auth:sanctum'])
    ->name('api.core.')
    ->group(function () {
        Route::get('/', [CoreController::class, 'index'])->name('index');
    });