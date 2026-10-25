<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Report\Http\Controllers\InvoiceController;
use App\Modules\Report\Http\Controllers\PayableReceivableController;
use App\Modules\Report\Http\Controllers\DashboardController;
use App\Modules\Report\Http\Controllers\ExportDataController;

Route::name('api.report.')->prefix('report')->middleware(['auth:sanctum'])->group(function () {
    // Invoicing (Both)
    Route::get('invoices/{id}/print-data', [InvoiceController::class, 'getPrintData']);

    // Protected Report Routes (Owner only)
    Route::middleware('role:owner')->group(function () {
        // A/R & A/P Management
        Route::get('receivables', [PayableReceivableController::class, 'indexReceivables']);
        Route::get('receivables/{id}', [PayableReceivableController::class, 'showReceivable']);
        Route::post('receivables', [PayableReceivableController::class, 'storeReceivable']);
        Route::put('receivables/{id}', [PayableReceivableController::class, 'updateReceivable']);
        Route::delete('receivables/{id}', [PayableReceivableController::class, 'destroyReceivable']);
        Route::post('receivables/{id}/pay', [PayableReceivableController::class, 'payReceivable']);

        Route::get('payables', [PayableReceivableController::class, 'indexPayables']);
        Route::get('payables/{id}', [PayableReceivableController::class, 'showPayable']);
        Route::post('payables', [PayableReceivableController::class, 'storePayable']);
        Route::put('payables/{id}', [PayableReceivableController::class, 'updatePayable']);
        Route::delete('payables/{id}', [PayableReceivableController::class, 'destroyPayable']);
        Route::post('payables/{id}/pay', [PayableReceivableController::class, 'payPayable']);

        // Dashboard
        Route::get('dashboard/summary', [DashboardController::class, 'summary']);
        Route::get('dashboard/sales-report', [DashboardController::class, 'salesReport']);

        // Exports (JSON data for client-side generation)
        Route::get('item-sales', [ExportDataController::class, 'itemSales']);
        Route::get('stock-movement', [ExportDataController::class, 'stockMovement']);
    });
});
