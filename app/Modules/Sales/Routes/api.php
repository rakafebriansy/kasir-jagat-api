<?php

use Illuminate\Support\Facades\Route;

use App\Modules\Sales\Http\Controllers\SalesOrderController;
use App\Modules\Sales\Http\Controllers\PosController;
use App\Modules\Sales\Http\Controllers\SaleCancellationController;

Route::name('api.sales.')->prefix('sales')->middleware(['auth:sanctum'])->group(function () {

    // Sales Order Management
    Route::get('orders', [SalesOrderController::class, 'index']);
    Route::post('orders', [SalesOrderController::class, 'store']);

    // POS Checkout
    Route::post('pos/checkout', [PosController::class, 'checkout']);

    // Cancellations
    Route::post('orders/{id}/request-cancel-otp', [SaleCancellationController::class, 'requestOtp']);
    Route::post('orders/{id}/cancel', [SaleCancellationController::class, 'requestCancellation']);
    Route::post('cancellations/{id}/approve', [SaleCancellationController::class, 'approveCancellation'])->middleware('role:owner');
    Route::post("cancellations/{id}/reject", [SaleCancellationController::class, "rejectCancellation"])->middleware("role:owner");
});
