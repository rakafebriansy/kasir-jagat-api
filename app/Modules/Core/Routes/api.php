<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Core\Http\Controllers\CoreController;
use App\Modules\Core\Http\Controllers\AuthController;

Route::name('api.core.')->prefix('core')->group(function () {
    
    // Unauthenticated Routes
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('/auth/register-tenant', [AuthController::class, 'registerTenant'])->name('auth.register-tenant');

    // Authenticated Routes
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('/', [CoreController::class, 'index'])->name('index');
        Route::post('/auth/register-employee', [AuthController::class, 'registerEmployee'])->name('auth.register-employee');
    });
});