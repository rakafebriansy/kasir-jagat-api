<?php
 
use Illuminate\Support\Facades\Route;
use App\Modules\Inventory\Http\Controllers\StockController;
use App\Modules\Inventory\Http\Controllers\InboundController;
use App\Modules\Inventory\Http\Controllers\StockAdjustmentController;
 
Route::name('api.inventory.')->prefix('inventory')->middleware(['auth:sanctum'])->group(function () {
    // Stock listing and history
    Route::get('stocks', [StockController::class, 'index']);
    Route::get('stocks/history', [StockController::class, 'history']);
    Route::get('stocks/bulk-history', [StockController::class, 'bulkHistory']);
 
    // Inventory mutations (Owner & Kasir)
    Route::post('inbounds', [InboundController::class, 'store'])->middleware('role:owner,kasir');
    Route::post('adjustments', [StockAdjustmentController::class, 'store'])->middleware('role:owner,kasir');
});
