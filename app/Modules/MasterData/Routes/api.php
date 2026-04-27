<?php

use Illuminate\Support\Facades\Route;
use App\Modules\MasterData\Http\Controllers\ItemController;
use App\Modules\MasterData\Http\Controllers\CategoryController;
use App\Modules\MasterData\Http\Controllers\UomController;

Route::name('api.master-data.')->prefix('master-data')->middleware(['auth:sanctum'])->group(function () {
    Route::apiResource('items', ItemController::class)->only(['index', 'show']);
    Route::apiResource('items', ItemController::class)->except(['index', 'show'])->middleware('role:owner');

    Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
    Route::apiResource('categories', CategoryController::class)->except(['index', 'show'])->middleware('role:owner');

    Route::apiResource('uoms', UomController::class)->only(['index', 'show']);
    Route::apiResource('uoms', UomController::class)->except(['index', 'show'])->middleware('role:owner');
});