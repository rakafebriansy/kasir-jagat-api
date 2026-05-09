<?php

use Illuminate\Support\Facades\Route;
use App\Modules\MasterData\Http\Controllers\ItemController;
use App\Modules\MasterData\Http\Controllers\CategoryController;
use App\Modules\MasterData\Http\Controllers\UomController;

Route::name('api.master-data.')->prefix('master-data')->middleware(['auth:sanctum'])->group(function () {
    // Read access
    Route::apiResource('items', ItemController::class)->only(['index', 'show']);
    Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
    Route::apiResource('uoms', UomController::class)->only(['index', 'show']);

    // Write access with permissions
    Route::post('items', [ItemController::class, 'store'])->middleware('permission:master_data,create');
    Route::put('items/{item}', [ItemController::class, 'update'])->middleware('permission:master_data,update');
    Route::delete('items/{item}', [ItemController::class, 'destroy'])->middleware('permission:master_data,delete');

    Route::post('categories', [CategoryController::class, 'store'])->middleware('permission:master_data,create');
    Route::put('categories/{category}', [CategoryController::class, 'update'])->middleware('permission:master_data,update');
    Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->middleware('permission:master_data,delete');

    Route::post('uoms', [UomController::class, 'store'])->middleware('permission:master_data,create');
    Route::put('uoms/{uom}', [UomController::class, 'update'])->middleware('permission:master_data,update');
    Route::delete('uoms/{uom}', [UomController::class, 'destroy'])->middleware('permission:master_data,delete');
});