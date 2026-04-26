<?php

namespace App\Modules\MasterData\Providers;

use Illuminate\Support\ServiceProvider;

class MasterDataServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {

        $viewPath = __DIR__ . '/../Resources/views';
        if (is_dir($viewPath)) {
            $this->loadViewsFrom($viewPath, strtolower('MasterData'));
        }

        $this->loadMigrationsFrom(
            __DIR__ . '/../database/migrations'
        );
    }
}