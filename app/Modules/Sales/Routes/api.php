<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Sales\Http\Controllers\PricelistController;
use App\Modules\Sales\Http\Controllers\SalesOrderController;
use App\Modules\Sales\Http\Controllers\PosController;
use App\Modules\Sales\Http\Controllers\SaleCancellationController;

Route::name('api.sales.')->prefix('sales')->middleware(['auth:sanctum'])->group(function () {
    // Pricelist Management
    Route::get('pricelists', [PricelistController::class, 'index']);
    Route::get('pricelists/{id}', [PricelistController::class, 'show']);
    Route::post('pricelists', [PricelistController::class, 'store']);
    Route::put('pricelists/{id}', [PricelistController::class, 'update']);
    Route::delete('pricelists/{id}', [PricelistController::class, 'destroy']);
    Route::post('pricelists/{id}/items', [PricelistController::class, 'syncItems']);
    Route::post('pricelists/{id}/customers', [PricelistController::class, 'syncCustomers']);

    // Sales Order Management
    Route::get('orders', [SalesOrderController::class, 'index']);
    Route::post('orders', [SalesOrderController::class, 'store']);

    // POS Checkout
    Route::post('pos/checkout', [PosController::class, 'checkout']);

    // Cancellations
    Route::post('orders/{id}/cancel', [SaleCancellationController::class, 'requestCancellation']);
    Route::post('cancellations/{id}/approve', [SaleCancellationController::class, 'approveCancellation']);
});
