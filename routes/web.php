<?php

use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', fn () => response()->json(['message' => 'Welcome to Kasir Jagat API']))
    ->withoutMiddleware([
        ValidateCsrfToken::class,
        StartSession::class,
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        ShareErrorsFromSession::class,
    ]);

Route::middleware('web')->group(function () {
    $modulesPath = app_path('Modules');

    if (File::isDirectory($modulesPath)) {
        foreach (File::directories(app_path('Modules')) as $module) {
            $routeFile = $module.'/Routes/web.php';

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
        ValidateCsrfToken::class,
        StartSession::class,
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        ShareErrorsFromSession::class,
    ]);
