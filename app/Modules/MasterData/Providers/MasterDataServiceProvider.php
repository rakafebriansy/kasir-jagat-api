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

        $this->loadViewsFrom(
            __DIR__ . '/../Resources/views',
            strtolower('MasterData')
        );

        $this->loadMigrationsFrom(
            __DIR__ . '/../database/migrations'
        );
    }
}