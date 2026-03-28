<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {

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