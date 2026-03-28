<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::prefix('api')
    ->middleware('api')
    ->group(function () {

        $modulesPath = app_path('Modules');

        if (File::isDirectory($modulesPath)) {
            foreach (File::directories($modulesPath) as $module) {
                $routeFile = $module . '/Routes/api.php';

                if (File::exists($routeFile)) {
                    require $routeFile;
                }
            }
        }

    });
