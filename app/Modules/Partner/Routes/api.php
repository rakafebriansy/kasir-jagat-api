<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Partner\Http\Controllers\PartnerController;
use App\Modules\Partner\Http\Controllers\CustomerController;
use App\Modules\Partner\Http\Controllers\SupplierController;

Route::name('api.partners.')->prefix('partners')->middleware(['auth:sanctum'])->group(function () {
    Route::get('/', [PartnerController::class, 'index'])->name('index');
    
    Route::apiResource('customers', CustomerController::class);
    Route::middleware('role:owner')->group(function () {
        Route::apiResource('suppliers', SupplierController::class)->except(['index', 'show']);
    });
    Route::apiResource('suppliers', SupplierController::class)->only(['index', 'show']);
});