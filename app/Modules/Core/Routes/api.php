<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Core\Http\Controllers\CoreController;
use App\Modules\Core\Http\Controllers\AuthController;
use App\Modules\Core\Http\Controllers\TenantController;
use App\Modules\Core\Http\Controllers\OutletController;
use App\Modules\Core\Http\Middleware\DiagnosticMiddleware;

Route::name('api.core.')->prefix('core')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('/auth/register-tenant', [AuthController::class, 'registerTenant'])->name('auth.register-tenant');
});

Route::name('api.core.')->prefix('core')->middleware(['auth:sanctum', DiagnosticMiddleware::class])->group(function () {
    Route::get('/debug-auth', function () {
        return response()->json([
            'message' => 'Auth Diagnostic Success',
            'user'    => auth()->user()
        ]);
    });

    Route::post('/auth/register-employee', [AuthController::class, 'registerEmployee'])->name('auth.register-employee');

    Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
    Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');

    Route::get('/outlets', [OutletController::class, 'index'])->name('outlets.index');
    Route::post('/outlets', [OutletController::class, 'store'])->name('outlets.store');
});