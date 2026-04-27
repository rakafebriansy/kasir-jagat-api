<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Inventory\Http\Controllers\StockController;
use App\Modules\Inventory\Http\Controllers\InboundController;
use App\Modules\Inventory\Http\Controllers\StockAdjustmentController;

Route::name('api.inventory.')->prefix('inventory')->middleware(['auth:sanctum'])->group(function () {
    // Stock listing and history
    Route::get('stocks', [StockController::class, 'index']);
    Route::get('stocks/{item_id}/history', [StockController::class, 'history']);

    // Inventory mutations (Owner only)
    Route::post('inbounds', [InboundController::class, 'store'])->middleware('role:owner');
    Route::post('adjustments', [StockAdjustmentController::class, 'store'])->middleware('role:owner');
});
