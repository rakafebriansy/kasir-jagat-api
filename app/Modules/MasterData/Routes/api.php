<?php

use Illuminate\Support\Facades\Route;
use App\Modules\MasterData\Http\Controllers\ItemController;
use App\Modules\MasterData\Http\Controllers\CategoryController;
use App\Modules\MasterData\Http\Controllers\UomController;

Route::name('api.master-data.')->prefix('master-data')->middleware(['auth:sanctum'])->group(function () {
    Route::apiResource('items', ItemController::class);
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('uoms', UomController::class);
});