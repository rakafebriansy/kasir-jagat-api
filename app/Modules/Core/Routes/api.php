<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Core\Http\Controllers\AuthController;
use App\Modules\Core\Http\Controllers\TenantController;
use App\Modules\Core\Http\Controllers\OutletController;

Route::name('api.core.')->prefix('core')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('auth.login');
    Route::post('/auth/register-tenant', [AuthController::class, 'registerTenant'])->middleware('throttle:5,1')->name('auth.register-tenant');

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('/debug-auth', function () {
            return response()->json([
                'message' => 'Auth Diagnostic Success',
                'user' => auth()->user()
            ]);
        });

        Route::post('/auth/check', [AuthController::class, 'checkStatus'])->name('auth.check-status');
        Route::put('/auth/profile', [AuthController::class, 'updateProfile'])->name('auth.update-profile');
        
        Route::middleware('role:owner')->group(function () {
            Route::post('/auth/register-employee', [AuthController::class, 'registerEmployee'])->name('auth.register-employee');
            Route::get('/employees', [AuthController::class, 'index'])->name('employees.index');
            Route::match(['put', 'patch'], '/employees/{id}', [AuthController::class, 'update'])->name('employees.update');
            Route::delete('/employees/{id}', [AuthController::class, 'destroy'])->name('employees.destroy');

            // Owner Password Reset via OTP
            Route::post('/auth/password/request-otp', [AuthController::class, 'requestPasswordOtp'])->name('auth.password.request-otp');
            Route::post('/auth/password/verify-otp', [AuthController::class, 'verifyPasswordOtp'])->name('auth.password.verify-otp');
            Route::post('/auth/password/reset', [AuthController::class, 'resetPassword'])->name('auth.password.reset');

            Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
            Route::post('/tenants', [TenantController::class, 'store'])->name('tenants.store');

            Route::post('/outlets', [OutletController::class, 'store'])->name('outlets.store');
            Route::put('/outlets/{outlet}', [OutletController::class, 'update'])->name('outlets.update');
            Route::delete('/outlets/{outlet}', [OutletController::class, 'destroy'])->name('outlets.destroy');
        });

        Route::get('/outlets', [OutletController::class, 'index'])->name('outlets.index');
    });
});