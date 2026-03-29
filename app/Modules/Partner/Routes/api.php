<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Partner\Http\Controllers\PartnerController;

Route::prefix('api/partner')
    ->middleware(['api', 'auth:sanctum'])
    ->name('api.partner.')
    ->group(function () {
        Route::get('/', [PartnerController::class, 'index'])->name('index');
    });