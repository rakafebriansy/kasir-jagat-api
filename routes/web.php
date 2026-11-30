<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::get('/', function () {
        return response()->json(['message' => 'Welcome to Kasir Jagat API']);
    });

    $modulesPath = app_path('Modules');

    if (File::isDirectory($modulesPath)) {
        foreach (File::directories(app_path('Modules')) as $module) {
            $routeFile = $module . '/Routes/web.php';

            if (File::exists($routeFile)) {
                require $routeFile;
            }
        }
    }
});

// Deployment & Setup Endpoint for cPanel
use App\Http\Controllers\SetupController;

Route::match(['get', 'post'], '/setup', [SetupController::class, 'handle'])
    ->middleware('throttle:5,1')
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    ]);