<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Partner\Http\Controllers\PartnerController;
use App\Modules\Partner\Http\Controllers\CustomerController;
use App\Modules\Partner\Http\Controllers\SupplierController;

Route::name('api.partners.')->prefix('partners')->middleware(['auth:sanctum'])->group(function () {
    Route::get('/', [PartnerController::class, 'index'])->name('index');
    
    // Customers
    Route::get('customers', [CustomerController::class, 'index']);
    Route::get('customers/{customer}', [CustomerController::class, 'show']);
    Route::post('customers', [CustomerController::class, 'store'])->middleware('permission:partner,create');
    Route::put('customers/{customer}', [CustomerController::class, 'update'])->middleware('permission:partner,update');
    Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->middleware('permission:partner,delete');

    // Suppliers
    Route::get('suppliers', [SupplierController::class, 'index']);
    Route::get('suppliers/{supplier}', [SupplierController::class, 'show']);
    Route::post('suppliers', [SupplierController::class, 'store'])->middleware('permission:partner,create');
    Route::put('suppliers/{supplier}', [SupplierController::class, 'update'])->middleware('permission:partner,update');
    Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])->middleware('permission:partner,delete');
});