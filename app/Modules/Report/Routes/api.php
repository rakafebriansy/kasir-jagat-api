<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Report\Http\Controllers\InvoiceController;
use App\Modules\Report\Http\Controllers\PayableReceivableController;
use App\Modules\Report\Http\Controllers\DashboardController;
use App\Modules\Report\Http\Controllers\ExportReportController;

Route::name('api.report.')->prefix('report')->middleware(['auth:sanctum'])->group(function () {
    // Invoicing
    Route::get('invoices/{id}/print-data', [InvoiceController::class, 'getPrintData']);

    // A/R & A/P Management
    Route::get('receivables', [PayableReceivableController::class, 'indexReceivables']);
    Route::post('receivables/{id}/pay', [PayableReceivableController::class, 'payReceivable']);
    Route::get('payables', [PayableReceivableController::class, 'indexPayables']);
    Route::post('payables/{id}/pay', [PayableReceivableController::class, 'payPayable']);

    // Dashboard
    Route::get('dashboard/summary', [DashboardController::class, 'summary']);

    // Exports
    Route::post('exports/request', [ExportReportController::class, 'requestExport']);
    Route::get('download/{filename}', [ExportReportController::class, 'download'])->name('download');
});
